<?php

namespace App\Services;

use App\Exports\LaporanExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Excel as JenisExcel;
use Maatwebsite\Excel\Facades\Excel;

class PembuatLaporan
{
    /** @return string isi berkas */
    public static function buat(string $format, string $jenis, array $tabel, string $dari, string $sampai): string
    {
        $kop = Rekap::kop($jenis, $dari, $sampai);
        if ($format === 'xlsx') {
            return Excel::raw(new LaporanExport($kop, $tabel['kolom'], $tabel['baris']), JenisExcel::XLSX);
        }

        // Hanya huruf yang dipakai yang ditanam, supaya berkasnya kecil.
        return Pdf::loadView('laporan', ['jenis' => $jenis, 'kop' => $kop, ...$tabel])
            ->setPaper('a4', 'landscape')->setOption('isFontSubsettingEnabled', true)->output();
    }
}
