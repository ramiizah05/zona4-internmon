<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Berkas;
use App\Models\User;
use App\Support\Aturan;
use App\Support\Gagal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FotoController extends Controller
{
    private const SISI = 512;

    /** Foto digambar ulang menjadi JPEG persegi, jadi data tambahan seperti lokasi GPS ikut hilang. */
    public function store(Request $request)
    {
        $request->validate(
            ['foto' => ['bail', 'required', 'file', 'mimes:jpg,png', 'max:5120', 'dimensions:min_width=64,min_height=64,max_width=4096,max_height=4096']],
            ['foto.required' => 'Pilih foto.', 'foto.max' => 'Ukuran foto lebih dari 5 MB.', 'foto.uploaded' => 'Ukuran foto lebih dari 5 MB.',
                'foto.dimensions' => 'Ukuran foto harus 64–4096 piksel.', 'foto.*' => 'Foto harus JPG atau PNG.'],
        );
        $gambar = @imagecreatefromstring($request->file('foto')->getContent()) ?: Gagal::salah(['foto' => 'Foto tidak bisa dibaca.']);
        [$lebar, $tinggi] = [imagesx($gambar), imagesy($gambar)];
        $sisi = min($lebar, $tinggi);
        $hasil = imagecreatetruecolor(self::SISI, self::SISI);
        imagefill($hasil, 0, 0, imagecolorallocate($hasil, 255, 255, 255));
        imagecopyresampled($hasil, $gambar, 0, 0, intdiv($lebar - $sisi, 2), intdiv($tinggi - $sisi, 2), self::SISI, self::SISI, $sisi, $sisi);
        ob_start();
        imagejpeg($hasil, null, 86);
        $isi = ob_get_clean();

        $path = 'berkas/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $isi);
        $user = $request->user();
        $lama = $user->foto()->first();
        DB::transaction(function () use ($user, $path, $isi, $lama) {
            $baru = Berkas::create([
                'pemilik_id' => $user->id, 'nama_file' => 'foto-profil.jpg', 'ukuran' => strlen($isi),
                'mime' => 'image/jpeg', 'path' => $path, 'dibuat_at' => Aturan::sekarang(),
            ]);
            $user->update(['foto_id' => $baru->id]);
            $lama?->delete();
        });
        if ($lama) {
            Storage::disk('local')->delete($lama->path);
        }

        return $this->data($user->fresh()->tampil());
    }

    public function destroy(Request $request)
    {
        $user = $request->user();
        if ($foto = $user->foto()->first()) {
            $user->update(['foto_id' => null]);
            $foto->delete();
            Storage::disk('local')->delete($foto->path);
        }

        return $this->data($user->fresh()->tampil());
    }

    /** Foto peserta hanya untuk yang boleh melihat datanya; foto pengelola untuk semua yang login. */
    public function show(Request $request, User $user)
    {
        if ($user->peserta && $user->id !== $request->user()->id) {
            Gate::authorize('lihat', $user->peserta);
        }
        $foto = $user->foto()->first();
        if (! $foto || ! Storage::disk('local')->exists($foto->path)) {
            Gagal::tolak(404, 'Foto tidak ditemukan.');
        }

        return Storage::disk('local')->response($foto->path, 'foto-profil.jpg', ['Content-Type' => 'image/jpeg']);
    }
}
