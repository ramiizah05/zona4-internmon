<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\Ekspor;
use App\Models\Notifikasi;
use App\Models\Peserta;
use App\Models\User;
use App\Support\Gagal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class Akun
{
    public static function aturanUser(?int $userId = null): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique('users', 'email')->ignore($userId)],
        ];
    }

    public static function aturanPeserta(?int $pesertaId = null): array
    {
        return [
            'nim' => ['required', 'string', 'regex:/^[0-9A-Za-z.\-]{5,20}$/', Rule::unique('peserta', 'nim')->ignore($pesertaId)],
            'prodi_id' => ['required', 'integer', 'exists:program_studi,id'],
            'periode_id' => ['required', 'integer', 'exists:periode,id'],
            'jenis' => ['required', Rule::in(['KP', 'TA'])],
        ];
    }

    /** bcrypt hanya memakai 72 byte pertama. */
    public static function aturanPassword(): array
    {
        return ['string', 'min:8', fn ($k, $v, $gagal) => strlen($v) > 72 ? $gagal('Password maksimal 72 karakter.') : null];
    }

    public static function aturanPembimbing(): array
    {
        return ['unit_kerja_id' => ['required', 'integer', 'exists:unit_kerja,id']];
    }

    public const PESAN = [
        'nama.required' => 'Nama wajib diisi.', 'nama.*' => 'Nama terlalu panjang.',
        'email.unique' => 'Email sudah dipakai akun lain.', 'email.*' => 'Tulis alamat email yang valid.',
        'nim.unique' => 'NIM sudah terdaftar.', 'nim.*' => 'NIM wajib diisi, 5–20 karakter.',
        'prodi_id.*' => 'Pilih program studi.', 'periode_id.*' => 'Pilih periode.', 'jenis.*' => 'Pilih jenis program.',
        'role.*' => 'Pilih role.', 'unit_kerja_id.*' => 'Pilih lokasi penugasan.',
        'password.*' => 'Password minimal 8 karakter.',
    ];

    /** @return array akun beserta password awal yang hanya ditampilkan sekali, untuk diberikan ke pemiliknya */
    public static function buat(Request $request, ?string $role = null): array
    {
        $input = $request->all();
        $input['role'] = $role ?? ($input['role'] ?? null);
        if (is_string($input['email'] ?? null)) {
            $input['email'] = User::normalEmail($input['email']);
        }
        $aturan = [...self::aturanUser(), 'role' => ['required', Rule::in(User::ROLE)], 'password' => ['nullable', ...self::aturanPassword()]];
        if ($input['role'] === 'peserta') {
            $aturan += self::aturanPeserta();
        }
        if ($input['role'] === 'pembimbing') {
            $aturan += self::aturanPembimbing();
        }
        $data = validator($input, $aturan, self::PESAN)->validate();

        return DB::transaction(function () use ($data) {
            $sandi = $data['password'] ?? User::sandiSementara();
            $u = User::create([
                'nama' => $data['nama'], 'email' => $data['email'], 'role' => $data['role'],
                'password' => $sandi, 'aktif' => true, 'wajib_ganti_password' => true,
                'unit_kerja_id' => $data['unit_kerja_id'] ?? null,
            ]);
            if ($u->role === 'peserta') {
                Peserta::create([
                    'user_id' => $u->id, 'nim' => $data['nim'], 'prodi_id' => $data['prodi_id'],
                    'periode_id' => $data['periode_id'], 'jenis' => $data['jenis'],
                ]);
            }
            AuditLog::catat('Membuat akun', ['objek_user_id' => $u->id], null, $u->role);

            return [...$u->refresh()->tampil(), 'password_sementara' => $sandi];
        });
    }

    /** Menghapus akun permanen. Akun peserta ikut membawa semua data dan berkasnya. */
    public static function hapus(User $user): void
    {
        $p = $user->peserta;
        if (! $p && self::tercatatDiPeserta($user)) {
            Gagal::tolak(422, 'Akun ini tercatat di data peserta, jadi tidak bisa dihapus. Nonaktifkan saja.');
        }
        $berkas = Berkas::where('pemilik_id', $user->id)
            ->when($p, fn ($q) => $q->orWhereIn('id', $p->dokumen()->pluck('file_id'))
                ->orWhereIn('id', DB::table('lampiran')->whereIn('jurnal_id', $p->jurnal()->pluck('id'))->pluck('file_id')))
            ->get();
        $ekspor = Ekspor::where('user_id', $user->id)->whereNotNull('path')->pluck('path');

        DB::transaction(function () use ($user, $p, $berkas) {
            AuditLog::catat('Menghapus akun', ['peserta_id' => $p?->id, 'objek_user_id' => $user->id], "{$user->nama} ({$user->email}, {$user->role})");
            if ($p) {
                // Kegiatan, lampiran, detail nilai, dan pendamping ikut terhapus lewat cascade.
                foreach (['feedback', 'penilaian', 'jurnal', 'milestone', 'izin', 'absensi', 'dokumen', 'penempatan'] as $relasi) {
                    $p->$relasi()->delete();
                }
                Notifikasi::where('tautan', "/bimbingan/{$p->id}")->orWhere('tautan', 'like', "/peserta/{$p->id}?%")->delete();
                $p->delete();
            }
            Notifikasi::where('user_id', $user->id)->delete();
            Ekspor::where('user_id', $user->id)->delete();
            AuditLog::where('user_id', $user->id)->update(['user_id' => null]);
            DB::table('sessions')->where('user_id', $user->id)->delete();
            Berkas::whereIn('id', $berkas->pluck('id'))->delete();
            $user->delete();
        });
        Storage::disk('local')->delete([...$berkas->pluck('path'), ...$ekspor]);
    }

    private static function tercatatDiPeserta(User $user): bool
    {
        $kolom = [
            'penempatan' => 'pembimbing_id', 'penempatan_pendamping' => 'user_id', 'penilaian' => 'pembimbing_id',
            'jurnal' => 'validator_id', 'izin' => 'diputuskan_oleh', 'feedback' => 'penulis_id',
        ];
        foreach ($kolom as $tabel => $k) {
            if (DB::table($tabel)->where($k, $user->id)->exists()) {
                return true;
            }
        }

        // Dokumen peserta yang diunggah admin.
        return DB::table('dokumen')->join('files', 'files.id', '=', 'dokumen.file_id')->where('files.pemilik_id', $user->id)->exists();
    }
}
