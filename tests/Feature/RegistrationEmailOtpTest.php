<?php

namespace Tests\Feature;

use App\Mail\RegistrationCode;
use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class RegistrationEmailOtpTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/register';

    private array $form = [
        'first_name' => 'Test', 'last_name' => 'Member',
        'phone' => '0912345678', 'email' => 'reader@example.org',
        'password' => 'Example123!', 'password_confirmation' => 'Example123!',
    ];

    protected function beforeRefreshingDatabase(): void
    {
        if (! app()->environment('testing') || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || config('database.connections.sqlite.url') || config('cache.default') !== 'array') {
            throw new \RuntimeException('Run this suite with SQLite :memory: and the array cache only.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing', app()->environment());
        Role::findOrCreate('member', 'web');
        Mail::fake();
    }

    private function requestCode(): string
    {
        $this->postJson(self::ENDPOINT, $this->form)
            ->assertStatus(202)->assertExactJson([
                'verification_required' => true, 'expires_in' => 300, 'resend_after' => 60,
            ]);
        $mail = Mail::sent(RegistrationCode::class)->last();
        $this->assertTrue($mail->hasTo($this->form['email']));
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $mail->code);
        $this->assertStringContainsString($mail->code, $mail->render());

        return $mail->code;
    }

    public function test_phone_only_registration_still_works(): void
    {
        unset($this->form['email']);
        $this->postJson(self::ENDPOINT, $this->form)->assertCreated()->assertJsonPath('user.role', 'member');
        $this->assertDatabaseHas('users', ['phone' => $this->form['phone'], 'email' => null, 'email_verified_at' => null]);
        Mail::assertNothingSent();
    }

    public function test_blank_email_is_optional(): void
    {
        $this->form['email'] = ' ';
        $this->postJson(self::ENDPOINT, $this->form)->assertCreated();
        Mail::assertNothingSent();
    }

    public function test_email_requires_confirmation_and_changes_reset_verification(): void
    {
        $otp = $this->requestCode();
        $this->assertDatabaseMissing('users', ['phone' => $this->form['phone']]);
        $this->postJson(self::ENDPOINT, $this->form + ['otp' => $otp])
            ->assertCreated()->assertJsonPath('user.email', $this->form['email'])->assertJsonMissingPath('access_token');
        $user = User::where('email', $this->form['email'])->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $user->update(['email' => 'other@example.org']);
        $this->assertNull($user->refresh()->email_verified_at);
        $this->assertFalse(app(OtpService::class)->verifyCode($this->form['email'], $this->form['phone'], $otp));
    }

    public function test_expired_code_is_rejected(): void
    {
        $otp = $this->requestCode();
        $this->travel(301)->seconds();
        $this->postJson(self::ENDPOINT, $this->form + ['otp' => $otp])->assertUnprocessable()->assertJsonValidationErrors('otp');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_attempt_limit_and_resend_cooldown(): void
    {
        $otp = $this->requestCode();
        $this->postJson(self::ENDPOINT, $this->form)->assertStatus(429);
        Mail::assertSent(RegistrationCode::class, 1);
        $wrong = $otp === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(self::ENDPOINT, $this->form + ['otp' => $wrong])->assertUnprocessable();
        }
        $this->postJson(self::ENDPOINT, $this->form + ['otp' => $otp])->assertUnprocessable();
        $this->travel(61)->seconds();
        $new = $this->requestCode();
        $this->postJson(self::ENDPOINT, $this->form + ['otp' => $new])->assertCreated();
    }

    public function test_code_is_bound_to_the_submitted_address_and_phone(): void
    {
        $otp = $this->requestCode();
        foreach (['email' => 'another@example.org', 'phone' => '0999999999'] as $field => $value) {
            $this->postJson(self::ENDPOINT, [$field => $value, 'otp' => $otp] + $this->form)
                ->assertUnprocessable()->assertJsonValidationErrors('otp');
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_invalid_inputs_do_not_trigger_email(): void
    {
        $this->postJson(self::ENDPOINT, ['email' => 'invalid'] + $this->form)->assertJsonValidationErrors('email');
        $this->postJson(self::ENDPOINT, ['otp' => '123'] + $this->form)->assertJsonValidationErrors('otp');
        Mail::assertNothingSent();
    }

    public function test_smtp_failure_does_not_create_an_account(): void
    {
        Mail::swap(\Mockery::mock(MailManager::class));
        Mail::shouldReceive('mailer')->with('smtp')->once()->andThrow(new TransportException('Simulated failure'));
        $this->postJson(self::ENDPOINT, $this->form)->assertStatus(503);
        $this->assertDatabaseCount('users', 0);
    }
}
