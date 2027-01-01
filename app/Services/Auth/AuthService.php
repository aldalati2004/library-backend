<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type RegisterData array{first_name: string, last_name: string, phone: string, password: string, email?: string|null, otp?: string|null}
 */
class AuthService
{
    public function __construct(private readonly OtpService $codes) {}

    // A null result means a challenge was sent and no user was created.
    /**
     * @param  RegisterData  $data
     */
    public function registerUser(array $data): ?User
    {
        $email = $data['email'] ?? null;
        if ($email !== null) {
            if (! isset($data['otp'])) {
                $this->codes->sendCode($email, $data['phone']);

                return null;
            }

            if (! $this->codes->verifyCode($email, $data['phone'], $data['otp'])) {
                throw ValidationException::withMessages(['otp' => ['Invalid or expired verification code.']]);
            }
        }

        return DB::transaction(function () use ($data, $email) {
            $user = new User([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'],
                'email' => $email,
                'password' => $data['password'],
            ]);
            if ($email !== null) {
                $user->email_verified_at = now();
            }
            $user->save();
            $user->assignRole('member');

            return $user->refresh();
        });
    }
}
