<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Aturan bisnis. Padanannya di tampilan ada di frontend/src/lib/aturan.js. */
final class Aturan
{
    public static function hariIni(): string
    {
        return now()->toDateString();
    }

    public static function jamSekarang(): string
    {
        return now()->format('H:i');
    }

    public static function sekarang(): string
    {
        return now()->format('Y-m-d H:i:s');
    }

    public static function iso(?string $waktu): ?string
    {
        return $waktu ? CarbonImmutable::parse($waktu)->toIso8601String() : null;
    }

    public static function tambahHari(string $tanggal, int $n): string
    {
        return CarbonImmutable::parse($tanggal)->addDays($n)->toDateString();
    }

    public static function selisihHari(string $dari, string $sampai): int
    {
        return (int) round(CarbonImmutable::parse($dari)->diffInDays(CarbonImmutable::parse($sampai)));
    }

    public static function hariKe(string $tanggal): int
    {
        return CarbonImmutable::parse($tanggal)->dayOfWeek;
    }

    public static function seninDari(string $tanggal): string
    {
        return self::tambahHari($tanggal, -((self::hariKe($tanggal) + 6) % 7));
    }

    /** @param array<string, mixed> $libur tanggal libur sebagai kunci */
    public static function hariKerja(string $tanggal, array $libur): bool
    {
        return ! in_array(self::hariKe($tanggal), [0, 6], true) && ! isset($libur[$tanggal]);
    }

    /** @return list<string> */
    public static function rentangTanggal(string $dari, string $sampai): array
    {
        $hasil = [];
        for ($t = $dari; $t <= $sampai; $t = self::tambahHari($t, 1)) {
            $hasil[] = $t;
        }

        return $hasil;
    }

    public static function keMenit(string $jam): int
    {
        [$j, $m] = array_map('intval', explode(':', $jam));

        return $j * 60 + $m;
    }

    public static function totalMenit(iterable $kegiatan): int
    {
        $total = 0;
        foreach ($kegiatan as $k) {
            if (! empty($k['jam_mulai']) && ! empty($k['jam_selesai'])) {
                $total += max(0, self::keMenit($k['jam_selesai']) - self::keMenit($k['jam_mulai']));
            }
        }

        return $total;
    }

    /** @return array<string, string> pesan kesalahan per field */
    public static function cekKegiatan(array $kegiatan): array
    {
        $e = [];
        foreach ($kegiatan as $i => $k) {
            $mulai = $k['jam_mulai'] ?? '';
            $selesai = $k['jam_selesai'] ?? '';
            if (trim($k['uraian'] ?? '') === '') {
                $e["kegiatan.$i.uraian"] = 'Uraian kegiatan wajib diisi.';
            }
            if (! $mulai) {
                $e["kegiatan.$i.jam_mulai"] = 'Jam mulai wajib diisi.';
            }
            if (! $selesai) {
                $e["kegiatan.$i.jam_selesai"] = 'Jam selesai wajib diisi.';
            }
            if (! $mulai || ! $selesai) {
                continue;
            }
            if ($selesai <= $mulai) {
                $e["kegiatan.$i.jam_selesai"] = 'Jam selesai harus setelah jam mulai.';

                continue;
            }
            foreach (array_slice($kegiatan, 0, $i) as $j => $l) {
                if (! empty($l['jam_mulai']) && ! empty($l['jam_selesai']) && $mulai < $l['jam_selesai'] && $l['jam_mulai'] < $selesai) {
                    $e["kegiatan.$i.jam_mulai"] = 'Jam tumpang tindih dengan kegiatan '.($j + 1).'.';
                    break;
                }
            }
        }
        if (self::totalMenit($kegiatan) > config('internmon.maks_menit_per_hari')) {
            $e['kegiatan'] = 'Total jam kegiatan maksimal 12 jam per hari.';
        }

        return $e;
    }

    public static function statusCheckIn(string $jam): string
    {
        $batas = self::keMenit(config('internmon.jam_masuk')) + config('internmon.toleransi_menit');

        return self::keMenit($jam) <= $batas ? 'hadir' : 'terlambat';
    }

    /** Jarak dua koordinat di permukaan bumi (haversine), dalam meter. */
    public static function jarakMeter(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;

        return 2 * 6371000 * asin(min(1, sqrt($a)));
    }

    /** Jumlah (skor x bobot) / 100, dua desimal. */
    public static function nilaiAkhir(iterable $detail): float
    {
        $jumlah = 0;
        foreach ($detail as $d) {
            $jumlah += (float) ($d['skor'] ?? 0) * (float) $d['bobot'];
        }

        return round($jumlah) / 100;
    }

    /** Konversi huruf di Formulir Penilaian PKL/TA. */
    public static function predikat(float $nilai): array
    {
        return match (true) {
            round($nilai) >= 80 => ['A', 'Baik Sekali'],
            round($nilai) >= 71 => ['B', 'Baik'],
            round($nilai) >= 60 => ['C', 'Cukup'],
            default => ['D', 'Kurang'],
        };
    }

    public static function statusPeriode(string $mulai, string $selesai, ?string $hari = null): string
    {
        $hari ??= self::hariIni();
        if ($hari < $mulai) {
            return 'akan_datang';
        }

        return $hari > $selesai ? 'selesai' : 'berjalan';
    }
}
