<?php

namespace App\Http\Middleware;

use App\Support\Gagal;
use Closure;
use Illuminate\Http\Request;

class SudahGantiPassword
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()->wajib_ganti_password) {
            Gagal::tolak(403, 'Ganti password dulu sebelum melanjutkan.');
        }

        return $next($request);
    }
}
