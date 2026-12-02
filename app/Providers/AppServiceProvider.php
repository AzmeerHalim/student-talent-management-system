<?php

namespace App\Providers;

use App\Models\Achievement;
use App\Observers\AchievementObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Achievement::observe(AchievementObserver::class);

        foreach (['password-reset-link' => 5, 'password-reset' => 10] as $name => $attempts) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($attempts)
                ->by($request->ip())
                ->response(fn (Request $request, array $headers) => redirect()->back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => 'Too many attempts. Please wait a minute and try again.'])
                    ->withHeaders($headers)));
        }
    }
}
