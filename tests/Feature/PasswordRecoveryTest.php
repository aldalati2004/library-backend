<?php

namespace Tests\Feature;

use App\Jobs\SendPasswordResetCode;
use App\Mail\PasswordResetCode;
use App\Mail\RegistrationCode;
use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(): User
    {
        $user = $this->libraryUser();
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    private function resetData(User $user, string $code): array
    {
        return ['phone' => $user->phone, 'otp' => $code, 'password' => 'NewSecret123!', 'password_confirmation' => 'NewSecret123!'];
    }

    public function test_request_is_queued_and_does_not_disclose_account_existence(): void
    {
        Queue::fake();
        $user = $this->verifiedUser();
        $response = $this->postJson('/api/forgot-password', ['phone' => $user->phone])->assertAccepted();
        $this->postJson('/api/forgot-password', ['phone' => '0999999999'])->assertAccepted()->assertExactJson($response->json());
        Queue::assertPushed(SendPasswordResetCode::class, fn ($job) => $job->phone === $user->phone);
        Mail::assertNothingSent();
    }

    public function test_no_code_is_mailed_to_unverified_or_disabled_accounts(): void
    {
        $user = $this->libraryUser();
        $this->postJson('/api/forgot-password', ['phone' => $user->phone])->assertAccepted();
        $user->email_verified_at = now();
        $user->status = 'disabled';
        $user->save();
        $this->postJson('/api/forgot-password', ['phone' => $user->phone])->assertAccepted();
        Mail::assertNothingSent();
    }

    public function test_only_a_valid_reset_code_changes_the_password_once_and_revokes_every_token(): void
    {
        $user = $this->verifiedUser();
        $user->createToken('phone');
        $user->createToken('tablet');
        $this->postJson('/api/forgot-password', ['phone' => $user->phone])->assertAccepted();
        $mail = Mail::sent(PasswordResetCode::class)->sole();
        $this->assertTrue($mail->hasTo($user->email));
        $wrong = $mail->code === '000000' ? '111111' : '000000';
        $this->postJson('/api/reset-password', $this->resetData($user, $wrong))->assertUnprocessable()->assertJsonValidationErrors('otp');
        $this->assertSame(2, $user->tokens()->count());
        $this->assertTrue(Hash::check('Example123!', $user->refresh()->password));
        $data = $this->resetData($user, $mail->code);
        $this->postJson('/api/reset-password', $data)->assertOk();
        $this->assertSame(0, $user->tokens()->count());
        $this->assertTrue(Hash::check('NewSecret123!', $user->refresh()->password));
        $this->postJson('/api/reset-password', $data)->assertUnprocessable()->assertJsonValidationErrors('otp');
    }

    public function test_expired_and_registration_codes_cannot_reset_a_password(): void
    {
        $user = $this->verifiedUser();
        app(OtpService::class)->sendCode($user->email, $user->phone);
        $registration = Mail::sent(RegistrationCode::class)->sole();
        $this->postJson('/api/reset-password', $this->resetData($user, $registration->code))->assertUnprocessable();
        $this->postJson('/api/forgot-password', ['phone' => $user->phone])->assertAccepted();
        $code = Mail::sent(PasswordResetCode::class)->sole()->code;
        $this->travel(OtpService::TTL + 1)->seconds();
        $this->postJson('/api/reset-password', $this->resetData($user, $code))->assertUnprocessable();
        $this->assertTrue(Hash::check('Example123!', $user->refresh()->password));
    }
}
