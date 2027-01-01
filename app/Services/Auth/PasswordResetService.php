<?php

namespace App\Services\Auth;

use App\Enums\OtpPurpose;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PasswordResetService
{
    public function __construct(
        private readonly OtpService $otpService
    ) {}

    /**
     * @return Builder<User>
     */
    private function eligibleUsers(string $phone): Builder
    {
        return User::query()
            ->where('phone', $phone)
            ->where('status', 'active')
            ->whereNotNull('email')
            ->whereNotNull('email_verified_at');
    }

    public function sendCode(string $phone): void
    {
        $user = $this->eligibleUsers($phone)->first();

        if (! $user || ! filled($user->email)) {
            return;
        }

        $this->otpService->sendCode(
            $user->email,
            $user->phone,
            OtpPurpose::ResetPassword
        );
    }

    public function resetPassword(
        string $phone,
        string $code,
        string $password
    ): void {
        $changed = DB::transaction(function () use (
            $phone,
            $code,
            $password
        ) {
            $user = $this->eligibleUsers($phone)
                ->lockForUpdate()
                ->first();

            if (! $user || ! filled($user->email)) {
                return false;
            }

            $valid = $this->otpService->verifyCode(
                $user->email,
                $user->phone,
                $code,
                OtpPurpose::ResetPassword
            );

            if (! $valid) {
                return false;
            }

            $user->password = Hash::make($password);
            $user->remember_token = null;

            if (! $user->save()) {
                throw new \RuntimeException('Password update failed.');
            }

            $user->tokens()->delete();

            return true;
        });

        if (! $changed) {
            throw ValidationException::withMessages([
                'otp' => ['Invalid or expired verification code.'],
            ]);
        }
    }
}
