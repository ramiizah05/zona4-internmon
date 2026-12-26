<?php

namespace App\Http\Middleware;

use App\Support\Gagal;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AkunAktif
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()->aktif) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
            }
            Gagal::tolak(403, 'Akun nonaktif.', ['akun' => 'nonaktif']);
        }

        return $next($request);
    }
}
