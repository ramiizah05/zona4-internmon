<?php

namespace App\Http\Controllers\Api\Aktivitas;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\AuditLog;
use App\Models\Notifikasi;
use App\Models\Penempatan;
use App\Services\Cetak;
use App\Services\Kehadiran;
use App\Services\Rekap;
use App\Support\Aturan;
use App\Support\Daftar;
use App\Support\Gagal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AbsensiController extends Controller
{
    private const JAM = '/^([01]\d|2[0-3]):[0-5]\d$/';

    public function index(Request $request, Kehadiran $kehadiran)
    {
        $p = $this->pesertaDipilih($request);
        $hari = $kehadiran->harian($p, Daftar::teks($request, 'dari') ?: null, Daftar::teks($request, 'sampai') ?: null);
        $hariIni = $p->absensi()->where('tanggal', Aturan::hariIni())->first();

        return $this->data([
            'hari' => array_reverse($hari),
            'rekap' => Kehadiran::hitung($hari),
            'hari_ini' => $hariIni?->tampil(),
            'hari_kerja' => Aturan::hariKerja(Aturan::hariIni(), $kehadiran->libur()),
            'area' => $p->penempatanAktif?->unitKerja?->area(),
        ]);
    }

    /** Daftar hadir PDF: seluruh masa magang, atau satu bulan (?bulan=2026-12). */
    public function cetak(Request $request, Kehadiran $kehadiran)
    {
        $p = $this->pesertaDipilih($request);
        $bulan = Daftar::teks($request, 'bulan');
        if ($bulan !== '' && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            Gagal::salah(['bulan' => 'Bulan tidak valid.']);
        }

        return $this->pdf(Cetak::presensi($p, $kehadiran, $bulan ?: null), trim("Daftar hadir {$p->user->nama} $bulan").'.pdf');
    }

    /** Posisi perangkat harus di dalam area lokasi penugasan. Posisinya hanya diperiksa, tidak disimpan. */
    private function pastikanDiArea(Request $request, Penempatan $t): void
    {
        $area = $t->unitKerja->area()
            ?? Gagal::tolak(422, "Titik absensi {$t->unitKerja->nama} belum diatur. Hubungi Admin.");
        [$lat, $lng, $akurasi] = [$request->input('latitude'), $request->input('longitude'), $request->input('akurasi')];
        if (! is_numeric($lat) || ! is_numeric($lng) || ! is_numeric($akurasi) || abs($lat) > 90 || abs($lng) > 180 || $akurasi < 0) {
            Gagal::tolak(422, 'Lokasi perangkat tidak terbaca. Aktifkan lokasi, lalu coba lagi.');
        }
        // Posisi yang melesetnya melebihi radius tidak bisa membuktikan peserta ada di area.
        if ($akurasi > $area['radius']) {
            Gagal::tolak(422, 'Lokasi perangkat belum akurat (±'.round($akurasi).' m). Nyalakan GPS atau Wi-Fi, lalu coba lagi.');
        }
        $jarak = Aturan::jarakMeter((float) $lat, (float) $lng, $area['latitude'], $area['longitude']);
        if ($jarak > $area['radius']) {
            Gagal::tolak(422, 'Anda berada '.ceil($jarak)." m dari {$area['nama']}. Absensi hanya bisa dalam radius {$area['radius']} m.");
        }
    }

    /** Jam selalu dari server. */
    public function checkIn(Request $request, Kehadiran $kehadiran)
    {
        $p = $this->pesertaSaya($request)->pastikanAktif();
        $t = $p->penempatanWajib();
        [$tanggal, $jam] = [Aturan::hariIni(), Aturan::jamSekarang()];
        if ($tanggal < $t->mulai || $tanggal > $t->selesai) {
            Gagal::tolak(422, 'Hari ini di luar masa penempatan Anda.');
        }
        if (! Aturan::hariKerja($tanggal, $kehadiran->libur())) {
            Gagal::tolak(422, 'Hari ini bukan hari kerja.');
        }
        $this->pastikanDiArea($request, $t);
        try {
            $a = Absensi::create(['peserta_id' => $p->id, 'tanggal' => $tanggal, 'check_in' => $jam, 'status' => Aturan::statusCheckIn($jam)]);
        } catch (UniqueConstraintViolationException) {
            Gagal::tolak(422, 'Anda sudah check-in hari ini.');
        }

        return $this->dibuat($a->refresh()->tampil());
    }

    public function checkOut(Request $request)
    {
        $p = $this->pesertaSaya($request)->pastikanAktif();
        $a = $p->absensi()->where('tanggal', Aturan::hariIni())->first() ?? Gagal::tolak(422, 'Anda belum check-in hari ini.');
        if ($a->check_out) {
            Gagal::tolak(422, 'Anda sudah check-out hari ini.');
        }
        $this->pastikanDiArea($request, $p->penempatanWajib());
        $a->update(['check_out' => Aturan::jamSekarang()]);

        return $this->data($a->tampil());
    }

    /** Pembimbing mencatatkan absensi di hari alpa, misalnya HP peserta mati atau dinas di luar area. */
    public function catat(Request $request, Kehadiran $kehadiran)
    {
        $p = $this->pesertaDipilih($request)->pastikanAktif();
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'check_in' => ['required', 'string', 'regex:'.self::JAM],
            'check_out' => ['required', 'string', 'regex:'.self::JAM],
            'alasan' => ['required', 'string', 'max:300'],
        ], [
            'tanggal.*' => 'Tanggal tidak valid.',
            'check_in.*' => 'Jam check-in wajib diisi.', 'check_out.*' => 'Jam check-out wajib diisi.',
            'alasan.max' => 'Alasan maksimal 300 karakter.', 'alasan.*' => 'Alasan wajib diisi.',
        ]);
        ['tanggal' => $tanggal, 'check_in' => $masuk, 'check_out' => $keluar] = $data;
        if ($keluar <= $masuk) {
            Gagal::salah(['check_out' => "Harus setelah jam check-in ($masuk)."]);
        }
        if (($kehadiran->harian($p, $tanggal, $tanggal)[0]['status'] ?? null) !== 'alpa') {
            Gagal::tolak(422, 'Absensi hanya bisa dicatatkan untuk hari yang berstatus alpa.');
        }
        try {
            $a = DB::transaction(function () use ($p, $tanggal, $masuk, $keluar, $data) {
                $a = Absensi::create([
                    'peserta_id' => $p->id, 'tanggal' => $tanggal, 'check_in' => $masuk, 'check_out' => $keluar, 'status' => Aturan::statusCheckIn($masuk),
                ]);
                $hari = Rekap::tanggal($tanggal);
                AuditLog::catat('Mencatatkan absensi', ['peserta_id' => $p->id], "$hari: alpa", "$hari: {$masuk}–{$keluar}. Alasan: ".trim($data['alasan']));
                Notifikasi::kirim($p->user_id, 'Absensi dicatatkan', "Absensi Anda $hari dicatat pembimbing, {$masuk}–{$keluar}.", '/');

                return $a;
            });
        } catch (UniqueConstraintViolationException) {
            Gagal::tolak(422, 'Absensi untuk tanggal ini sudah ada.');
        }

        return $this->dibuat($a->refresh()->tampil());
    }

    /** Koreksi check-out yang terlewat oleh pembimbing. */
    public function koreksi(Request $request, Absensi $absensi)
    {
        $this->terjangkau($absensi->peserta_id)->pastikanAktif();
        if ($absensi->tanggal === Aturan::hariIni()) {
            Gagal::tolak(422, 'Absensi hari ini belum bisa dikoreksi.');
        }
        $jam = $request->input('check_out');
        $masuk = substr($absensi->check_in, 0, 5);
        if (! is_string($jam) || ! preg_match(self::JAM, $jam)) {
            Gagal::salah(['check_out' => 'Jam check-out wajib diisi.']);
        }
        if ($jam <= $masuk) {
            Gagal::salah(['check_out' => "Harus setelah jam check-in ($masuk)."]);
        }
        AuditLog::catat('Mengoreksi check-out', ['peserta_id' => $absensi->peserta_id], $absensi->tampil()['check_out'], $jam);
        $absensi->update(['check_out' => $jam]);

        return $this->data($absensi->tampil());
    }
}
