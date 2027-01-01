<?php

namespace App\Services\Auth;

use App\Enums\OtpPurpose;
use App\Mail\PasswordResetCode;
use App\Mail\RegistrationCode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class OtpService
{
    public const TTL = 300;
    public const RESEND_AFTER = 60;

    public function generateCode(): string
    {
        return sprintf('%06d', random_int(0, 999999));
    }

    private function cacheKey(
        string $email,
        OtpPurpose $purpose
    ): string {
        return "otp:{$purpose->value}:" .
            hash('sha256', strtolower(trim($email)));
    }

    private function digest(string $key, string $phone, string $code): string
    {
        return hash_hmac('sha256', "$key|$phone|$code", config('app.key'));
    }

    public function sendCode(
        string $email,
        string $phone,
        OtpPurpose $purpose = OtpPurpose::Register
    ): bool {
        $email = strtolower(trim($email));
        $key = $this->cacheKey($email, $purpose);

        // Serialise delivery and verification, including retries from another device.
        $sent = Cache::lock($key . ':lock', 120)->get(function () use ($key, $email, $phone, $purpose) {
            $wait = Cache::get($key . ':next', 0) - now()->timestamp;
            if ($wait > 0) {
                throw new TooManyRequestsHttpException($wait, 'Please wait before requesting another code.');
            }
            if (RateLimiter::tooManyAttempts($key . ':hour', 5)) {
                throw new TooManyRequestsHttpException(RateLimiter::availableIn($key . ':hour'), 'Too many email requests.');
            }

            RateLimiter::hit($key . ':hour', 3600);
            $previous = Cache::get($key);
            do {
                $code = $this->generateCode();
            } while (isset($previous['digest']) && hash_equals($previous['digest'], $this->digest($key, $phone, $code)));

            // Never use the log mailer for an OTP. Keep the previous code on transport failure.
            try {
                $mail = match ($purpose) {
                    OtpPurpose::Register => new RegistrationCode($code),

                    OtpPurpose::ResetPassword => new PasswordResetCode($code),
                };

                Mail::mailer('smtp')
                    ->to($email)
                    ->send($mail);
            } catch (TransportExceptionInterface $error) {

                Log::warning('OTP email delivery failed.', [
                    'purpose' => $purpose->value,
                    'type' => $error::class,
                ]);

                abort(503, 'Could not send the verification email. Please try again later.');
            }

            $this->storeCode($key, $phone, $code);

            return true;
        });

        if (! $sent) {
            throw new TooManyRequestsHttpException(3, 'Verification already in progress.');
        }

        return true;
    }

    // Only the sender may store a challenge. The caller already holds the per-address lock.
    private function storeCode(string $key, string $phone, string $code): void
    {
        $now = now()->timestamp;
        $saved = Cache::put($key, [
            'digest' => $this->digest($key, $phone, $code),
            'attempts_left' => 5,
            'expires_at' => $now + self::TTL,
        ], self::TTL);
        abort_unless($saved, 503, 'Verification unavailable.');
        abort_unless(Cache::put($key . ':next', $now + self::RESEND_AFTER, self::RESEND_AFTER), 503, 'Verification unavailable.');
    }

    public function verifyCode(
        string $email,
        string $phone,
        string $code,
        OtpPurpose $purpose = OtpPurpose::Register
    ): bool {
        $key = $this->cacheKey($email, $purpose);

        return Cache::lock($key . ':lock', 10)->get(function () use ($key, $phone, $code) {
            $data = Cache::get($key);
            if ($data === null) {
                return false;
            }
            $remaining = $data['expires_at'] - now()->timestamp;
            if ($remaining <= 0 || $data['attempts_left'] <= 0) {
                Cache::forget($key);

                return false;
            }
            if (hash_equals($data['digest'], $this->digest($key, $phone, $code))) {
                return Cache::forget($key);
            }

            if (--$data['attempts_left'] === 0) {
                Cache::forget($key);
            } else {
                abort_unless(Cache::put($key, $data, $remaining), 503, 'Verification unavailable.');
            }

            return false;
        });
    }
}
