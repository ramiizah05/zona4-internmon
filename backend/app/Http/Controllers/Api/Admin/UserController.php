<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Penempatan;
use App\Models\User;
use App\Services\Akun;
use App\Support\Daftar;
use App\Support\Gagal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $baris = User::with(['peserta', 'unitKerja'])->orderBy('id')->get()->map->tampil()->all();

        return response()->json(Daftar::dariArray($request, $baris, ['nama', 'email']));
    }

    public function pembimbing()
    {
        return $this->data(User::where('role', 'pembimbing')->where('aktif', true)->orderBy('nama')->get(['id', 'nama', 'unit_kerja_id']));
    }

    public function store(Request $request)
    {
        return $this->dibuat(Akun::buat($request));
    }

    public function update(Request $request, User $user)
    {
        $input = ['nama' => $request->input('nama', $user->nama), 'email' => $request->input('email', $user->email)];
        if (is_string($input['email'])) {
            $input['email'] = User::normalEmail($input['email']);
        }
        $aturan = Akun::aturanUser($user->id);
        if ($user->adalah('pembimbing') && $request->has('unit_kerja_id')) {
            $input['unit_kerja_id'] = $request->input('unit_kerja_id');
            $aturan += Akun::aturanPembimbing();
        }
        $data = validator($input, $aturan, Akun::PESAN)->validate();
        $aktif = $request->input('aktif');
        if ($aktif === false && $user->id === $request->user()->id) {
            Gagal::tolak(422, 'Anda tidak bisa menonaktifkan akun sendiri.');
        }

        DB::transaction(function () use ($user, $data, $aktif) {
            $user->fill($data);
            if (is_bool($aktif) && $aktif !== $user->aktif) {
                AuditLog::catat('Mengubah status akun', ['objek_user_id' => $user->id],
                    $user->aktif ? 'aktif' : 'nonaktif', $aktif ? 'aktif' : 'nonaktif');
                $user->aktif = $aktif;
            }
            $pindah = $user->isDirty('unit_kerja_id');
            $user->save();
            if ($pindah) {
                $this->pindahkanBimbingan($user);
            }
        });

        return $this->data($user->fresh()->tampil());
    }

    /** Lokasi peserta aktif selalu mengikuti lokasi pembimbingnya. */
    private function pindahkanBimbingan(User $pembimbing): void
    {
        $penempatan = Penempatan::with('unitKerja')->where('pembimbing_id', $pembimbing->id)->where('aktif', true)
            ->where('unit_kerja_id', '!=', $pembimbing->unit_kerja_id)
            ->whereHas('peserta', fn ($q) => $q->where('status', 'aktif'))->get();
        $baru = $pembimbing->unitKerja()->value('nama');
        foreach ($penempatan as $t) {
            AuditLog::catat('Mengubah penempatan', ['peserta_id' => $t->peserta_id],
                "{$t->unitKerja->nama} / {$pembimbing->nama}", "$baru / {$pembimbing->nama}");
            $t->update(['unit_kerja_id' => $pembimbing->unit_kerja_id]);
        }
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            Gagal::tolak(422, 'Anda tidak bisa menghapus akun sendiri.');
        }
        Akun::hapus($user);

        return $this->data(null);
    }

    public function resetPassword(User $user)
    {
        $sandi = User::sandiSementara();
        $user->update(['password' => $sandi, 'wajib_ganti_password' => true]);
        AuditLog::catat('Mereset password', ['objek_user_id' => $user->id]);

        return $this->data(['password_sementara' => $sandi]);
    }
}
