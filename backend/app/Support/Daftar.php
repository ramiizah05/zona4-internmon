<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Konvensi daftar: ?page=1&per_page=20&q=&sort=-tanggal&filter[status]=diajukan */
final class Daftar
{
    public static function teks(Request $request, string $kunci): string
    {
        $v = $request->query($kunci);

        return is_string($v) ? trim($v) : '';
    }

    /** @return array<string, string> */
    public static function saringan(Request $request): array
    {
        $f = $request->query('filter');

        return is_array($f) ? array_filter($f, fn ($v) => is_string($v) && $v !== '') : [];
    }

    private static function perHalaman(Request $request): int
    {
        return min(100, max(1, (int) self::teks($request, 'per_page') ?: 20));
    }

    private static function halaman(Request $request, int $total, int $perHalaman): array
    {
        $akhir = max(1, (int) ceil($total / $perHalaman));
        $page = min($akhir, max(1, (int) self::teks($request, 'page') ?: 1));

        return ['page' => $page, 'per_page' => $perHalaman, 'total' => $total, 'last_page' => $akhir];
    }

    /** Untuk data kecil yang kolomnya sudah dihitung (pengguna, peserta, master). */
    public static function dariArray(Request $request, array $baris, array $kolomCari = []): array
    {
        $kata = mb_strtolower(self::teks($request, 'q'));
        if ($kata !== '') {
            $baris = array_filter($baris, function ($x) use ($kata, $kolomCari) {
                foreach ($kolomCari as $k) {
                    if (str_contains(mb_strtolower((string) ($x[$k] ?? '')), $kata)) {
                        return true;
                    }
                }

                return false;
            });
        }
        foreach (self::saringan($request) as $kolom => $nilai) {
            $baris = array_filter($baris, function ($x) use ($kolom, $nilai) {
                $v = $x[$kolom] ?? null;

                return (is_bool($v) ? ($v ? 'true' : 'false') : (string) $v) === $nilai;
            });
        }
        $baris = array_values($baris);
        if ($sort = self::teks($request, 'sort')) {
            $arah = str_starts_with($sort, '-') ? -1 : 1;
            $k = ltrim($sort, '-');
            usort($baris, function ($a, $b) use ($k, $arah) {
                [$x, $y] = [$a[$k] ?? null, $b[$k] ?? null];
                $hasil = is_numeric($x) && is_numeric($y) && ! is_string($x) && ! is_string($y)
                    ? $x <=> $y
                    : strcasecmp((string) (is_scalar($x) ? $x : ''), (string) (is_scalar($y) ? $y : ''));

                return $hasil * $arah;
            });
        }
        $meta = self::halaman($request, count($baris), self::perHalaman($request));

        return ['data' => array_slice($baris, ($meta['page'] - 1) * $meta['per_page'], $meta['per_page']), 'meta' => $meta];
    }

    /** Untuk tabel yang bisa besar (jurnal, izin, notifikasi). */
    public static function dariQuery(Request $request, Builder $query, array $bolehUrut, string $urutBawaan, callable $tampil): array
    {
        $sort = self::teks($request, 'sort');
        if (! in_array(ltrim($sort, '-'), $bolehUrut, true)) {
            $sort = $urutBawaan;
        }
        $arah = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $meta = self::halaman($request, (clone $query)->count(), self::perHalaman($request));
        $baris = $query->orderBy(ltrim($sort, '-'), $arah)->orderBy('id', $arah)
            ->forPage($meta['page'], $meta['per_page'])->get();

        return ['data' => $baris->map($tampil)->all(), 'meta' => $meta];
    }
}
