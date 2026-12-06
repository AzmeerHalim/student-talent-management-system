<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const COOKIE = 'talentsys_locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie(self::COOKIE);
        $default = app()->getLocale();

        if (! in_array($locale, config('app.supported_locales'), true) || $locale === $default) {
            return $next($request);
        }

        app()->setLocale($locale);

        try {
            return $next($request);
        } finally {
            app()->setLocale($default);
        }
    }
}
