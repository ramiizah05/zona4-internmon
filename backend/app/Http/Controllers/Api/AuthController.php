<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Gagal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function info()
    {
        return $this->data(['akun_contoh' => config('internmon.akun_contoh')]);
    }

    public function login(Request $request)
    {
        $data = $request->validate(
            ['email' => ['required', 'string', 'max:190'], 'password' => ['required', 'string', 'max:200']],
            ['email.*' => 'Email wajib diisi.', 'password.*' => 'Password wajib diisi.'],
        );
        $email = User::normalEmail($data['email']);
        $kunci = 'login:'.sha1($email.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            Gagal::tolak(422, 'Terlalu banyak percobaan. Coba lagi dalam satu menit.');
        }
        $user = User::where('email', $email)->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($kunci, 60);
            Gagal::tolak(422, 'Email atau password salah.');
        }
        RateLimiter::clear($kunci);
        if (! $user->aktif) {
            Gagal::tolak(403, 'Akun nonaktif.', ['akun' => 'nonaktif']);
        }
        if (! $request->hasSession()) {
            Gagal::tolak(403, 'Login hanya bisa dilakukan dari aplikasi web.');
        }
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return $this->data($user->tampil());
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $this->data(null);
    }

    public function me(Request $request)
    {
        return $this->data($request->user()->tampil());
    }

    public function password(Request $request)
    {
        $user = $request->user();
        $lama = (string) (is_string($request->input('password_lama')) ? $request->input('password_lama') : '');
        $baru = (string) (is_string($request->input('password')) ? $request->input('password') : '');
        $e = [];
        if (! Hash::check($lama, $user->password)) {
            $e['password_lama'] = 'Password saat ini tidak cocok.';
        }
        // bcrypt hanya memakai 72 byte pertama.
        if (mb_strlen($baru) < 8) {
            $e['password'] = 'Password baru minimal 8 karakter.';
        } elseif (strlen($baru) > 72) {
            $e['password'] = 'Password baru maksimal 72 karakter.';
        } elseif ($baru === $lama) {
            $e['password'] = 'Password baru harus berbeda dari yang lama.';
        }
        if ($baru !== $request->input('password_konfirmasi')) {
            $e['password_konfirmasi'] = 'Konfirmasi password tidak cocok.';
        }
        if ($e) {
            Gagal::salah($e);
        }
        $user->update(['password' => $baru, 'wajib_ganti_password' => false]);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return $this->data($user->tampil());
    }

    public function profil(Request $request)
    {
        $data = $request->validate(
            ['telepon' => ['nullable', 'string', 'regex:/^[0-9+\s\-]{8,20}$/']],
            ['telepon.*' => 'Nomor telepon hanya berisi angka, 8–20 digit.'],
        );
        $request->user()->update(['telepon' => $data['telepon'] ?? '']);

        return $this->data($request->user()->tampil());
    }
}
