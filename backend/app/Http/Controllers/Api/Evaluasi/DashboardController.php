<?php

namespace App\Http\Controllers\Api\Evaluasi;

use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\Izin;
use App\Models\Jurnal;
use App\Models\Peserta;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\Kehadiran;
use App\Services\Kelengkapan;
use App\Support\Aturan;
use App\Support\Daftar;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index(Request $request, Kehadiran $kehadiran)
    {
        $user = $request->user();
        $aktif = Peserta::terjangkau($user)->where('status', 'aktif')->with(Peserta::RELASI)->orderBy('id')->get();

        return $this->data($user->adalah('admin') ? $this->admin($aktif) : $this->pembimbing($aktif, $kehadiran, $user));
    }

    private function admin(Collection $aktif): array
    {
        $hari = Aturan::hariIni();
        $v = $aktif->map(fn (Peserta $p) => $p->tampil());

        return [
            'aktif' => $v->count(),
            'akan_selesai' => $v->filter(fn ($p) => $p['penempatan'] && $p['penempatan']['selesai'] >= $hari
                && Aturan::selisihHari($hari, $p['penempatan']['selesai']) <= 14)->values(),
            'belum_ditempatkan' => $v->filter(fn ($p) => ! $p['penempatan'])->values(),
            'dokumen_menunggu' => Dokumen::where('status', 'diunggah')->with('peserta.user')->orderBy('id')->get()
                ->map(fn (Dokumen $d) => [...$d->tampil(), 'peserta' => $d->peserta->user->nama]),
            'siap_ditutup' => $aktif->filter(fn (Peserta $p) => Kelengkapan::lengkap($p))->map(fn (Peserta $p) => $p->tampil())->values(),
        ];
    }

    private function pembimbing(Collection $aktif, Kehadiran $kehadiran, User $aku): array
    {
        $hari = Aturan::hariIni();
        $aktif->load(['absensi', 'izin']);
        $ids = $aktif->pluck('id');
        $antrian = Jurnal::whereIn('peserta_id', $ids)->where('status', 'diajukan')->with(Jurnal::RELASI)
            ->orderBy('tanggal')->orderBy('id')->get()->map->tampil();
        $perhatian = $aktif->map(function (Peserta $p) use ($kehadiran, $hari) {
            $k = Kehadiran::hitung($kehadiran->harian($p));
            $telat = $p->milestone->filter(fn ($m) => $m->progress < 100 && $m->target_tanggal < $hari)->count();
            $alasan = array_values(array_filter([
                $k['alpa'] ? "{$k['alpa']} hari alpa" : null,
                $k['belum_lengkap'] ? "{$k['belum_lengkap']} absensi tanpa check-out" : null,
                $telat ? "$telat milestone lewat tenggat" : null,
                $k['terlambat'] >= 3 ? "{$k['terlambat']} kali terlambat" : null,
            ]));

            return $alasan ? ['id' => $p->id, 'nama' => $p->user->nama, 'alasan' => $alasan] : null;
        })->filter()->values();

        return [
            'bimbingan' => $ids->count(), 'antrian' => $antrian, 'perhatian' => $perhatian,
            'izin_menunggu' => Izin::whereIn('peserta_id', $ids)->where('status', 'diajukan')->count(),
            'belum_dinilai' => $aktif->filter(fn (Peserta $p) => $p->penilai()?->id === $aku->id && $p->penilaian?->status !== 'difinalisasi')->count(),
        ];
    }

    /** Statistik semua peserta, bisa disaring per periode. */
    public function analitik(Request $request, Kehadiran $kehadiran)
    {
        $periode = Daftar::teks($request, 'periode_id');
        $semua = Peserta::query()
            ->when($periode !== '', fn ($q) => $q->where('periode_id', (int) $periode))
            ->with([...Peserta::RELASI, 'absensi', 'izin', 'jurnal.kegiatan'])->orderBy('id')->get();
        $harian = $semua->flatMap(fn (Peserta $p) => $kehadiran->harian($p));
        $minggu = $harian->groupBy(fn ($h) => Aturan::seninDari($h['tanggal']));
        $senin = $minggu->keys()->sort()->values();
        $deret = [];
        for ($s = $senin->first(); $s && $s <= $senin->last(); $s = Aturan::tambahHari($s, 7)) {
            $deret[] = ['senin' => $s, ...Kehadiran::hitung($minggu->get($s, collect())->all())];
        }
        $nilai = $semua->map->penilaian->filter(fn ($n) => $n?->status === 'difinalisasi');
        $lihat = $semua->map(fn (Peserta $p) => $p->tampil());

        $perUnit = UnitKerja::orderBy('id')->get()->map(fn ($u) => [
            'nama' => $u->nama, 'jumlah' => $lihat->filter(fn ($p) => ($p['penempatan']['unit_kerja_id'] ?? null) === $u->id)->count(),
        ])->push(['nama' => 'Belum ditempatkan', 'jumlah' => $lihat->filter(fn ($p) => ! $p['penempatan'])->count()]);

        return $this->data([
            'total' => $semua->count(), 'aktif' => $semua->where('status', 'aktif')->count(),
            'kehadiran' => Kehadiran::hitung($harian->all()),
            'menit' => $semua->sum(fn (Peserta $p) => Kehadiran::menitDisetujui($p)),
            'rata_nilai' => $nilai->isEmpty() ? null : round($nilai->avg('nilai_akhir'), 2),
            'jumlah_nilai' => $nilai->count(),
            'per_unit' => $perUnit->sortByDesc('jumlah')->values(),
            'per_minggu' => array_slice($deret, -20),
            'progress' => $lihat->where('status', 'aktif')
                ->map(fn ($p) => ['id' => $p['id'], 'nama' => $p['nama'], 'foto' => $p['foto'], 'unit_kerja' => $p['unit_kerja'], 'progress' => $p['progress']])
                ->sortBy('progress')->values(),
        ]);
    }
}
