<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
        RateLimiter::for('sign-in', fn (Request $request): array => $this->authLimits($request, $request->input('email'), 6));

        RateLimiter::for('registration-send', fn (Request $request): array => $this->authLimits(
            $request,
            $request->routeIs('register.store') ? $request->input('email') : $request->session()->get('registration_otp_email'),
            3,
        ));

        RateLimiter::for('registration-verify', fn (Request $request): array => $this->authLimits(
            $request,
            $request->session()->get('registration_otp_email'),
            6,
        ));
    }

    /** @return list<Limit> */
    private function authLimits(Request $request, mixed $email, int $attemptsPerMinute): array
    {
        $identity = is_string($email) ? mb_strtolower(trim($email)) : '';
        $key = $identity !== '' ? 'email:'.hash('sha256', $identity) : 'session:'.$request->session()->getId();

        return [
            Limit::perMinute(300)->by('ip:'.$request->ip()),
            Limit::perMinute($attemptsPerMinute)->by($key),
        ];
    }
}
