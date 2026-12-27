<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceDomain
{
    /**
     * Send visitors who arrive on another host or scheme to the address in APP_URL.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $url = rtrim((string) config('app.url'), '/');

        if (config('app.enforce_domain') && $url !== '' && $request->root() !== $url && ! $request->is('up')) {
            return redirect()->away($url.$request->getRequestUri());
        }

        return $next($request);
    }
}
