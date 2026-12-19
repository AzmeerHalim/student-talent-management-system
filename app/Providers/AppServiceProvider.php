<?php

namespace App\Providers;

use App\Models\Achievement;
use App\Observers\AchievementObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->isProduction()) {
            // A local Vite server can leave public/hot behind even when the site uses the production build.
            Vite::useHotFile(storage_path('framework/vite-production.hot'));
        }

        // Every new or changed password needs mixed-case letters, a number and a symbol.
        Password::defaults(fn () => Password::min(8)->letters()->mixedCase()->numbers()->symbols());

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
