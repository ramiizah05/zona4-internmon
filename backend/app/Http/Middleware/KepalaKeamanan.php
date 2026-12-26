<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class KepalaKeamanan
{
    public function handle(Request $request, Closure $next)
    {
        $respons = $next($request);
        $respons->headers->set('X-Content-Type-Options', 'nosniff');
        $respons->headers->set('X-Frame-Options', 'DENY');
        $respons->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        if ($request->is('api/*')) {
            // Data pribadi tidak boleh tersimpan di cache browser atau perantara.
            $respons->headers->set('Cache-Control', 'no-store, private');
        }

        return $respons;
    }
}
