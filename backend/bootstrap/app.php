<?php

use App\Http\Middleware\AkunAktif;
use App\Http\Middleware\KepalaKeamanan;
use App\Http\Middleware\Peran;
use App\Http\Middleware\SudahGantiPassword;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->redirectGuestsTo('/login');
        $middleware->alias(['peran' => Peran::class, 'akun.aktif' => AkunAktif::class, 'password.baru' => SudahGantiPassword::class]);
        $middleware->append(KepalaKeamanan::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        // Semua kegagalan API: { message, errors } dengan satu pesan per field.
        $gagal = fn (string $pesan, int $status, array $errors = []) => response()->json(['message' => $pesan, 'errors' => (object) $errors], $status);

        $exceptions->render(function (ValidationException $e, Request $request) use ($gagal) {
            if ($request->is('api/*')) {
                return $gagal('Periksa kembali isian yang ditandai.', 422, array_map(fn ($m) => $m[0], $e->errors()));
            }
        });
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($gagal) {
            if ($request->is('api/*')) {
                return $gagal('Anda belum login.', 401);
            }
        });
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($gagal) {
            if ($request->is('api/*')) {
                $status = $e->getStatusCode();

                return $gagal(match ($status) {
                    403 => $e->getMessage() ?: 'Anda tidak berhak membuka halaman ini.',
                    404 => 'Data tidak ditemukan.',
                    405 => 'Alamat tidak ditemukan.',
                    413 => 'Ukuran berkas terlalu besar.',
                    419 => 'Token keamanan kedaluwarsa. Coba lagi.',
                    429 => 'Terlalu banyak permintaan. Coba lagi dalam satu menit.',
                    default => 'Permintaan tidak bisa diproses.',
                }, $status);
            }
        });
        $exceptions->respond(function ($response, Throwable $e, Request $request) use ($gagal) {
            return $request->is('api/*') && $response->getStatusCode() === 500 && ! config('app.debug')
                ? $gagal('Terjadi kesalahan di server.', 500)
                : $response;
        });
    })->create();
