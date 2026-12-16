<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectPublicHttpToHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->isProduction() || $request->isSecure()) {
            return $next($request);
        }

        $origin = parse_url((string) config('app.url'));
        if (($origin['scheme'] ?? null) !== 'https' || strcasecmp($origin['host'] ?? '', $request->getHost()) !== 0) {
            return $next($request);
        }

        $authority = $origin['host'].(isset($origin['port']) ? ':'.$origin['port'] : '');
        $url = 'https://'.$authority.$request->getRequestUri();

        return redirect()->away($url, $request->isMethodSafe() ? 308 : 303);
    }
}
