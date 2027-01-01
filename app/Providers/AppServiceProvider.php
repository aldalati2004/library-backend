<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Sanctum::authenticateAccessTokensUsing(
            static fn (PersonalAccessToken $token, bool $valid): bool => $valid
                && $token->tokenable instanceof User && $token->tokenable->status === 'active'
        );

        RateLimiter::for('login', static function (Request $request): array {
            $limits = [Limit::perMinute(30)->by('ip:'.$request->ip())];
            $phone = $request->input('phone');
            if (is_string($phone) && preg_match('/\A09[0-9]{8}\z/', $phone)) {
                $limits[] = Limit::perMinute(5)->by('phone:'.$phone)
                    ->after(static fn (Response $response): bool => $response->getStatusCode() === 401);
            }

            return $limits;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
