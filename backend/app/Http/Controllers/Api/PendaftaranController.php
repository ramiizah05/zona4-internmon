<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Notifikasi;
use App\Models\Periode;
use App\Models\Peserta;
use App\Models\ProgramStudi;
use App\Models\Universitas;
use App\Models\User;
use App\Services\Akun;
use App\Services\Unggahan;
use App\Support\Aturan;
use App\Support\Gagal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Mahasiswa mendaftar sendiri; akunnya langsung aktif tanpa persetujuan. */
class PendaftaranController extends Controller
{
    /** Isi pilihan formulir publik; hanya nama, tanpa data pribadi. */
    public function pilihan()
    {
        return $this->data([
            'universitas' => Universitas::orderBy('nama')->get(['id', 'nama']),
            'prodi' => ProgramStudi::orderBy('nama')->get(['id', 'nama', 'universitas_id']),
            'periode' => Periode::where('tanggal_selesai', '>=', Aturan::hariIni())->orderBy('tanggal_mulai')
                ->get(['id', 'nama', 'tanggal_mulai', 'tanggal_selesai']),
        ]);
    }

    public function store(Request $request)
    {
        $input = $request->all();
        if (is_string($input['email'] ?? null)) {
            $input['email'] = User::normalEmail($input['email']);
        }
        $data = validator($input, [
            ...Akun::aturanUser(), ...Akun::aturanPeserta(),
            'telepon' => ['required', 'string', 'regex:/^[0-9+\s\-]{8,20}$/'],
            'password' => ['required', ...Akun::aturanPassword()],
            'password_konfirmasi' => ['required', 'same:password'],
            'surat' => Unggahan::SURAT,
        ], [
            ...Akun::PESAN, ...Unggahan::pesan('surat', 'PDF, JPG, atau PNG', 5), 'surat.required' => 'Unggah surat pengantar dari kampus.',
            'telepon.*' => 'Nomor HP hanya berisi angka, 8–20 digit.',
            'password_konfirmasi.*' => 'Konfirmasi password tidak cocok.',
        ])->validate();
        if (Periode::whereKey($data['periode_id'])->where('tanggal_selesai', '<', Aturan::hariIni())->exists()) {
            Gagal::salah(['periode_id' => 'Periode ini sudah selesai.']);
        }

        $surat = Unggahan::simpan($request->file('surat'), $data['nama']);
        try {
            $user = DB::transaction(fn () => $this->buatPeserta($data, $surat));
        } catch (Throwable $e) {
            Storage::disk('local')->delete($surat['path']);
            throw $e;
        }
        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
        }

        return $this->dibuat($user->tampil());
    }

    private function buatPeserta(array $data, array $surat): User
    {
        $u = User::create([
            'nama' => $data['nama'], 'email' => $data['email'], 'telepon' => $data['telepon'], 'role' => 'peserta',
            'password' => $data['password'], 'aktif' => true, 'wajib_ganti_password' => false,
        ]);
        $p = Peserta::create([
            'user_id' => $u->id, 'nim' => $data['nim'], 'prodi_id' => $data['prodi_id'], 'periode_id' => $data['periode_id'], 'jenis' => $data['jenis'],
        ]);
        $berkas = Berkas::create([...$surat, 'pemilik_id' => $u->id, 'dibuat_at' => Aturan::sekarang()]);
        Dokumen::create([
            'peserta_id' => $p->id, 'jenis' => 'surat_pengantar', 'file_id' => $berkas->id, 'catatan' => '', 'dibuat_at' => Aturan::sekarang(),
        ]);
        AuditLog::catat('Mendaftar sendiri', ['peserta_id' => $p->id, 'objek_user_id' => $u->id], null, 'peserta');
        foreach (User::where('role', 'admin')->where('aktif', true)->pluck('id') as $admin) {
            Notifikasi::kirim($admin, 'Peserta baru mendaftar', "{$u->nama} mendaftar {$p->jenis} dan menunggu penempatan.", "/peserta/{$p->id}?tab=penempatan");
        }

        return $u->refresh();
    }
}
