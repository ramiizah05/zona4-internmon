<?php

namespace App\Services;

use App\Models\KriteriaPenilaian;
use App\Models\Penilaian;
use App\Models\Peserta;
use App\Support\Aturan;
use App\Support\Gagal;
use Barryvdh\DomPDF\Facade\Pdf;

/** Formulir PDF siap cetak untuk satu peserta. */
class Cetak
{
    private const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    private const STATUS = [
        'hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa', 'belum_lengkap' => 'Tanpa check-out',
    ];

    private static function pdf(string $view, array $data, string $arah): string
    {
        $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(resource_path('images/logo_pertamina.png')));

        return Pdf::loadView("cetak.$view", ['logo' => $logo, ...$data])->setPaper('a4', $arah)->output();
    }

    public static function angka(?float $n): string
    {
        return $n === null ? '' : rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ',');
    }

    /** Lembar penilaian dengan tata letak Formulir Penilaian PKL/TA. Yang belum diisi dibiarkan kosong. */
    public static function penilaian(Peserta $p): string
    {
        $n = Penilaian::lihat($p);
        $final = $n['status'] === 'difinalisasi';
        $bagian = [];
        foreach (collect($n['detail'])->groupBy(fn ($d) => $d['kelompok'] ?? '') as $kelompok => $detail) {
            $lengkap = $detail->every(fn ($d) => $d['skor'] !== null);
            $bagian[] = [
                'judul' => mb_strtoupper(KriteriaPenilaian::KELOMPOK[$kelompok] ?? ''),
                'detail' => $detail->all(),
                // Bobot formulir = persen / 5, lalu subtotal dibagi 10.
                'nilai' => $lengkap ? round($detail->sum(fn ($d) => $d['skor'] * $d['bobot'] / 5) / 10, 2) : null,
            ];
        }
        $lengkap = collect($n['detail'])->every(fn ($d) => $d['skor'] !== null);

        return self::pdf('penilaian', [
            'p' => $p->tampil(), 'n' => $n, 'final' => $final, 'bagian' => $bagian,
            'total' => $lengkap ? (float) $n['nilai_akhir'] : null,
            'penilai' => $final ? $n['pembimbing'] : $p->penilai()?->nama,
            'tanggal' => $final ? Rekap::tanggal(substr($n['difinalisasi_at'], 0, 10)) : '',
        ], 'landscape');
    }

    /** Daftar hadir selama masa penempatan, atau satu bulan saja. */
    public static function presensi(Peserta $p, Kehadiran $kehadiran, ?string $bulan = null): string
    {
        $t = $p->penempatanAktif ?? Gagal::tolak(422, 'Peserta ini belum punya lokasi penugasan.');
        $hari = $kehadiran->harian($p, $bulan ? "$bulan-01" : null, $bulan ? date('Y-m-t', strtotime("$bulan-01")) : null);
        $dari = $bulan ? max("$bulan-01", $t->mulai) : $t->mulai;
        $sampai = $bulan ? min(date('Y-m-t', strtotime("$bulan-01")), $t->selesai) : min($t->selesai, max(Aturan::hariIni(), $t->mulai));

        return self::pdf('presensi', [
            'p' => $p->tampil(), 'rekap' => Kehadiran::hitung($hari),
            'rentang' => $dari <= $sampai ? Rekap::tanggal($dari).' s.d. '.Rekap::tanggal($sampai) : '-',
            'masa' => Rekap::tanggal($t->mulai).' s.d. '.Rekap::tanggal($t->selesai),
            'baris' => array_map(fn ($h) => [
                self::HARI[Aturan::hariKe($h['tanggal'])].', '.Rekap::tanggal($h['tanggal']),
                $h['check_in'] ?? '', $h['check_out'] ?? '', self::STATUS[$h['status']],
            ], $hari),
            'dicetak' => Rekap::tanggal(Aturan::hariIni()),
        ], 'portrait');
    }
}
