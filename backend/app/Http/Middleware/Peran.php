<?php

namespace App\Http\Middleware;

use App\Support\Gagal;
use Closure;
use Illuminate\Http\Request;

class Peran
{
    public function handle(Request $request, Closure $next, string ...$role)
    {
        if (! $request->user()->adalah(...$role)) {
            Gagal::tolak(403, 'Anda tidak berhak membuka halaman ini.');
        }

        return $next($request);
    }
}
