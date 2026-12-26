<?php

namespace App\Http\Controllers\Api\Aktivitas;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Izin;
use App\Models\Notifikasi;
use App\Models\Peserta;
use App\Support\Aturan;
use App\Support\Daftar;
use App\Support\Gagal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IzinController extends Controller
{
    private function tampil(Izin $i): array
    {
        return [...$i->tampil(), 'peserta' => $i->peserta->user->nama, 'foto' => $i->peserta->user->alamatFoto(), 'pemutus' => $i->pemutus?->nama];
    }

    public function index(Request $request)
    {
        $query = Izin::query()->whereIn('peserta_id', Peserta::terjangkau($request->user())->pluck('id'))->with(['peserta.user', 'pemutus']);
        if ($status = Daftar::saringan($request)['status'] ?? null) {
            $query->where('status', $status);
        }
        if ($kata = Daftar::teks($request, 'q')) {
            $query->whereHas('peserta.user', fn ($u) => $u->where('nama', 'like', '%'.addcslashes($kata, '%_\\').'%'));
        }

        return response()->json(Daftar::dariQuery($request, $query, ['mulai', 'selesai', 'status'], '-mulai', fn (Izin $i) => $this->tampil($i)));
    }

    public function store(Request $request)
    {
        $p = $this->pesertaSaya($request)->pastikanAktif();
        $t = $p->penempatanWajib();
        $data = $request->validate([
            'jenis' => ['required', 'in:izin,sakit'],
            'mulai' => ['required', 'date_format:Y-m-d', "after_or_equal:{$t->mulai}", "before_or_equal:{$t->selesai}"],
            'selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:mulai', "before_or_equal:{$t->selesai}"],
            'alasan' => ['required', 'string', 'max:1000'],
        ], [
            'jenis.*' => 'Pilih jenis izin.',
            'mulai.required' => 'Tanggal mulai wajib diisi.', 'mulai.*' => 'Tanggal di luar masa penempatan Anda.',
            'selesai.required' => 'Tanggal selesai wajib diisi.', 'selesai.after_or_equal' => 'Tidak boleh sebelum tanggal mulai.',
            'selesai.*' => 'Tanggal di luar masa penempatan Anda.',
            'alasan.required' => 'Alasan wajib diisi.', 'alasan.*' => 'Alasan terlalu panjang.',
        ]);

        $izin = DB::transaction(function () use ($p, $data, $request) {
            Peserta::whereKey($p->id)->lockForUpdate()->first();
            $bentrok = $p->izin()->where('status', '!=', 'ditolak')
                ->where('mulai', '<=', $data['selesai'])->where('selesai', '>=', $data['mulai'])->exists();
            if ($bentrok) {
                Gagal::salah(['mulai' => 'Sudah ada pengajuan izin pada tanggal ini.']);
            }
            $i = Izin::create([...$data, 'peserta_id' => $p->id, 'catatan' => '', 'dibuat_at' => Aturan::sekarang()]);
            $p->kabariPembimbing('Izin diajukan', "{$request->user()->nama} mengajukan {$i->jenis}.", '/persetujuan-izin');

            return $i;
        });

        return $this->dibuat($izin->refresh()->tampil());
    }

    public function keputusan(Request $request, Izin $izin)
    {
        $p = $this->terjangkau($izin->peserta)->pastikanAktif();
        if ($izin->status !== 'diajukan') {
            Gagal::tolak(422, 'Izin ini sudah diputuskan.');
        }
        $status = $request->input('status');
        if (! in_array($status, ['diterima', 'ditolak'], true)) {
            Gagal::tolak(422, 'Keputusan tidak dikenal.');
        }
        $catatan = is_string($request->input('catatan')) ? trim($request->input('catatan')) : '';
        if ($status === 'ditolak' && $catatan === '') {
            Gagal::salah(['catatan' => 'Catatan wajib diisi.']);
        }
        AuditLog::catat('Memutuskan izin', ['peserta_id' => $p->id], $izin->status, $status);
        $izin->update(['status' => $status, 'catatan' => $catatan, 'diputuskan_oleh' => $request->user()->id]);
        Notifikasi::kirim($p->user_id, "Izin $status", $catatan ?: "Pengajuan {$izin->jenis} Anda $status.", '/izin');

        return $this->data($izin->tampil());
    }
}
