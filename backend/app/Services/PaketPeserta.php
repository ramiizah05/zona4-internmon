<?php

namespace App\Services;

use App\Models\Peserta;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/** Laporan, foto, PPT, dan nilai peserta yang programnya selesai dalam satu .zip. */
class PaketPeserta
{
    private const FOLDER = ['laporan_akhir' => 'Laporan', 'presentasi' => 'PPT', 'foto' => 'Foto'];

    /** @return string path berkas sementara; pemanggil yang menghapusnya */
    public static function buat(Peserta $p): string
    {
        $path = tempnam(sys_get_temp_dir(), 'paket');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Arsip peserta gagal dibuat.');
        }
        $dokumen = $p->dokumen()->whereIn('jenis', array_keys(self::FOLDER))->where('status', 'diverifikasi')->with('file')->orderBy('id')->get();
        $terpakai = [];
        foreach ($dokumen as $d) {
            if (! Storage::disk('local')->exists($d->file->path)) {
                continue;
            }
            $nama = self::FOLDER[$d->jenis].'/'.$d->file->nama_file;
            if (isset($terpakai[$nama])) {
                $nama = self::FOLDER[$d->jenis]."/{$d->id}_{$d->file->nama_file}";
            }
            $terpakai[$nama] = true;
            $zip->addFile(Storage::disk('local')->path($d->file->path), $nama);
        }
        if ($p->penilaian?->status === 'difinalisasi') {
            $zip->addFromString('Nilai/Formulir penilaian '.self::namaAman($p).'.pdf', Cetak::penilaian($p));
        }
        if (! $zip->count()) {
            $zip->addFromString('Kosong.txt', 'Belum ada berkas terverifikasi untuk peserta ini.');
        }
        $zip->close();

        return $path;
    }

    public static function namaAman(Peserta $p): string
    {
        return trim(preg_replace('/[^\pL\pN \-]+/u', ' ', $p->user->nama)) ?: "Peserta {$p->id}";
    }
}
