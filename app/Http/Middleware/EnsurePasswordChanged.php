<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends a signed-in account flagged with must_change_password to the
 * Change Password page until a personal password has been chosen.
 */
class EnsurePasswordChanged
{
    /** Routes a flagged account may still use. */
    private const ALLOWED_ROUTES = [
        'account.password.edit',
        'account.password.update',
        'logout',
        'locale.update',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->must_change_password || $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, __('Change your password to continue.'));
        }

        return redirect()->route('account.password.edit');
    }
}
