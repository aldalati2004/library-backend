<?php

namespace App\Jobs;

use App\Services\Auth\PasswordResetService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class SendPasswordResetCode implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public string $phone
    ) {}

    public function handle(PasswordResetService $service): void
    {
        try {
            $service->sendCode($this->phone);
        } catch (TooManyRequestsHttpException) {
            return;
        }
    }
}
