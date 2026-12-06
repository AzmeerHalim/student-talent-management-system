<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        $returnTo = $request->input('return_to');

        if (! is_string($returnTo) || ! preg_match('~^/(?!/)[^\x00-\x20]*$~D', $returnTo) || str_contains($returnTo, '\\')) {
            $returnTo = '/';
        }

        return redirect($returnTo)->withCookie(cookie(SetLocale::COOKIE, $locale, 60 * 24 * 365));
    }
}
