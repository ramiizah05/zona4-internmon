<?php

namespace App\Services;

use App\Models\Peserta;

/** Syarat sebelum program peserta boleh ditutup. */
class Kelengkapan
{
    public static function untuk(Peserta $p): array
    {
        // Draft di hari tanpa absensi tidak bisa diajukan, jadi tidak boleh menahan penutupan program.
        $kehadiran = new Kehadiran;
        $jurnal = $p->jurnal()->where('status', '!=', 'disetujui')->get()
            ->reject(fn ($j) => $j->status !== 'diajukan' && $kehadiran->tanpaAbsensi($p, $j->tanggal))->count();
        $izin = $p->izin()->where('status', 'diajukan')->count();
        $sah = $p->dokumen()->where('status', 'diverifikasi')->pluck('jenis');

        return [
            ['label' => 'Sudah ditempatkan dan punya pembimbing', 'ok' => $p->penempatan()->where('aktif', true)->exists()],
            ['label' => $jurnal ? "$jurnal jurnal belum disetujui" : 'Semua jurnal disetujui', 'ok' => ! $jurnal],
            ['label' => $izin ? "$izin izin belum diputuskan" : 'Semua izin sudah diputuskan', 'ok' => ! $izin],
            ['label' => 'Laporan akhir sudah diverifikasi', 'ok' => $sah->contains('laporan_akhir')],
            ['label' => 'Presentasi (PPT) sudah diverifikasi', 'ok' => $sah->contains('presentasi')],
            ['label' => 'Foto kegiatan sudah diverifikasi', 'ok' => $sah->contains('foto')],
            ['label' => 'Penilaian sudah difinalisasi', 'ok' => $p->penilaian()->where('status', 'difinalisasi')->exists()],
        ];
    }

    public static function lengkap(Peserta $p): bool
    {
        return ! in_array(false, array_column(self::untuk($p), 'ok'), true);
    }
}
