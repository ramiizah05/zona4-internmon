<?php

namespace App\Services;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use ZipArchive;

/** Aturan dan penyimpanan berkas yang diunggah pengguna. */
class Unggahan
{
    // mimes memeriksa isi berkas, extensions memeriksa namanya.
    public const SURAT = ['bail', 'required', 'file', 'extensions:pdf,jpg,jpeg,png', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];

    private const POWERPOINT = [
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    /** Berkas dokumen dan lampiran jurnal; PPT diperbolehkan. */
    public static function aturan(): array
    {
        return ['bail', 'required', 'file', 'extensions:pdf,jpg,jpeg,png,ppt,pptx', 'max:20480', function (string $k, UploadedFile $file, Closure $gagal) {
            $sah = isset(self::POWERPOINT[self::ekstensi($file)])
                ? self::isiPowerpoint($file)
                : in_array($file->guessExtension(), ['pdf', 'jpg', 'png'], true);
            if (! $sah) {
                $gagal('Tipe berkas harus PDF, JPG, PNG, PPT, atau PPTX.');
            }
        }];
    }

    /** @return array<string, string> */
    public static function pesan(string $kunci, string $tipe = 'PDF, JPG, PNG, PPT, atau PPTX', int $mb = 20): array
    {
        return [
            "$kunci.required" => 'Pilih berkas.', "$kunci.max" => "Ukuran berkas lebih dari $mb MB.",
            "$kunci.uploaded" => "Ukuran berkas lebih dari $mb MB.", "$kunci.*" => "Tipe berkas harus $tipe.",
        ];
    }

    private static function ekstensi(UploadedFile $file): string
    {
        return Str::lower($file->getClientOriginalExtension());
    }

    /** Tipe PPT tidak selalu dikenali dari isinya, jadi cirinya diperiksa langsung. */
    private static function isiPowerpoint(UploadedFile $file): bool
    {
        if (self::ekstensi($file) === 'ppt') {
            return file_get_contents($file->getRealPath(), length: 8) === "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
        }
        $zip = new ZipArchive;
        if ($zip->open($file->getRealPath(), ZipArchive::RDONLY) !== true) {
            return false;
        }
        $ada = $zip->locateName('ppt/presentation.xml') !== false;
        $zip->close();

        return $ada;
    }

    private static function bagianNama(string $orang): string
    {
        return mb_substr(trim(preg_replace('/[^\pL\pN]+/u', '-', $orang), '-'), 0, 60) ?: 'Peserta';
    }

    /** Contoh: 20261222-070500_Andi-Pratama_laporan.pdf */
    public static function nama(string $asli, string $orang): string
    {
        $asli = preg_replace('/[\x00-\x1F\x7F\/\\\\]/u', '_', $asli) ?: 'berkas';
        if (mb_strlen($asli) > 120) {
            $asli = mb_substr($asli, 0, 110).'.'.pathinfo($asli, PATHINFO_EXTENSION);
        }

        return now()->format('Ymd-His').'_'.self::bagianNama($orang).'_'.$asli;
    }

    /** Berkas yang diunggah admin untuk peserta diberi nama pesertanya. */
    public static function gantiOrang(string $nama, string $orang): string
    {
        return preg_replace('/^(\d{8}-\d{6}_)[^_]+_/', '${1}'.self::bagianNama($orang).'_', $nama);
    }

    /** @return array{nama_file: string, ukuran: int, mime: string, path: string} */
    public static function simpan(UploadedFile $file, string $orang): array
    {
        $ekstensi = self::ekstensi($file);

        return [
            'nama_file' => self::nama($file->getClientOriginalName(), $orang), 'ukuran' => $file->getSize(),
            'mime' => self::POWERPOINT[$ekstensi] ?? $file->getMimeType(),
            'path' => $file->storeAs('berkas', Str::uuid().'.'.$ekstensi, 'local'),
        ];
    }
}
