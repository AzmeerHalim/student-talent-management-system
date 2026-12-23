<?php

namespace App\Providers;

use App\Models\Achievement;
use App\Observers\AchievementObserver;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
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

        $this->brandAuthenticationEmails();

        foreach (['password-reset-link' => 5, 'password-reset' => 10] as $name => $attempts) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($attempts)
                ->by($request->ip())
                ->response(fn (Request $request, array $headers) => redirect()->back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => 'Too many attempts. Please wait a minute and try again.'])
                    ->withHeaders($headers)));
        }
    }

    /**
     * Name TalentSys and the recipient in the password reset and email
     * verification messages instead of using Laravel's generic wording.
     */
    private function brandAuthenticationEmails(): void
    {
        ResetPassword::toMailUsing(fn (object $notifiable, string $token) => (new MailMessage)
            ->subject('[TalentSys FSKTM] Reset your password')
            ->greeting("Hello {$notifiable->name},")
            ->line('We received a request to reset the password for your TalentSys account.')
            ->action('Reset password', route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]))
            ->line('This link expires in '.config('auth.passwords.'.config('auth.defaults.passwords').'.expire').' minutes and can be used once.')
            ->line('If you did not ask for this, you can ignore this email. Your password stays the same.')
            ->salutation('TalentSys, FSKTM UTHM'));

        VerifyEmail::toMailUsing(fn (object $notifiable, string $url) => (new MailMessage)
            ->subject('[TalentSys FSKTM] Verify your email address')
            ->greeting("Hello {$notifiable->name},")
            ->line('Thank you for registering with TalentSys. Verify your email address to open the student portal.')
            ->action('Verify email address', $url)
            ->line('This link expires in '.config('auth.verification.expire', 60).' minutes.')
            ->line('If you did not create a TalentSys account, you can ignore this email.')
            ->salutation('TalentSys, FSKTM UTHM'));
    }
}
