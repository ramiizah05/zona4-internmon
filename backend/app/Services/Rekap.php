<?php

namespace App\Services;

use App\Models\Peserta;
use App\Models\User;
use Illuminate\Support\Collection;

/** Data rekap untuk pratinjau dan berkas ekspor. */
class Rekap
{
    public const JENIS = ['peserta' => 'Rekap peserta', 'kehadiran' => 'Rekap kehadiran', 'nilai' => 'Rekap nilai'];

    private const STATUS = ['aktif' => 'Aktif', 'selesai' => 'Selesai', 'diarsipkan' => 'Diarsipkan'];

    private const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public static function tanggal(string $t): string
    {
        return (int) substr($t, 8, 2).' '.self::BULAN[(int) substr($t, 5, 2) - 1].' '.substr($t, 0, 4);
    }

    /** @param array{jenis?: string, periode_id?: string, unit_kerja_id?: string, dari?: ?string, sampai?: ?string} $f */
    public static function data(User $user, array $f): array
    {
        $dari = $f['dari'] ?? null;
        $sampai = $f['sampai'] ?? null;
        $jenis = $f['jenis'] ?? 'peserta';

        /** @var Collection<int, Peserta> $peserta */
        $peserta = Peserta::terjangkau($user)
            ->when($f['periode_id'] ?? null, fn ($q, $id) => $q->where('periode_id', $id))
            ->with([...Peserta::RELASI, 'absensi', 'izin', 'jurnal.kegiatan', 'penilaian.detail', 'penilaian.pembimbing'])
            ->get()
            ->filter(function (Peserta $p) use ($f, $dari, $sampai) {
                $t = $p->penempatanAktif;
                if (($f['unit_kerja_id'] ?? null) && $t?->unit_kerja_id !== (int) $f['unit_kerja_id']) {
                    return false;
                }

                return ! $t || ((! $sampai || $t->mulai <= $sampai) && (! $dari || $t->selesai >= $dari));
            })
            ->sortBy(fn (Peserta $p) => mb_strtolower($p->user->nama))
            ->values();

        $kehadiran = new Kehadiran;
        $final = fn (Peserta $p) => $p->penilaian?->status === 'difinalisasi' ? $p->penilaian : null;

        if ($jenis === 'kehadiran') {
            return $peserta->flatMap(function (Peserta $p) use ($kehadiran, $dari, $sampai) {
                $bulan = collect($kehadiran->harian($p, $dari, $sampai))->groupBy(fn ($h) => substr($h['tanggal'], 0, 7));

                return $bulan->map(fn ($hari, $b) => [
                    'nama' => $p->user->nama, 'nim' => $p->nim, 'bulan' => (string) $b, ...Kehadiran::hitung($hari->all()),
                ])->values();
            })->all();
        }
        if ($jenis === 'nilai') {
            return $peserta->filter($final)->map(fn (Peserta $p) => [
                'nama' => $p->user->nama, 'nim' => $p->nim,
                'detail' => $p->penilaian->detail->map->tampil()->all(),
                'nilai_akhir' => $p->penilaian->nilai_akhir, 'pembimbing' => $p->penilaian->pembimbing?->nama,
            ])->values()->all();
        }

        return $peserta->map(function (Peserta $p) use ($kehadiran, $final, $dari, $sampai) {
            $v = $p->tampil();

            return [
                'nama' => $v['nama'], 'nim' => $v['nim'], 'universitas' => $v['universitas'], 'prodi' => $v['prodi'],
                'unit_kerja' => $v['unit_kerja'], 'pembimbing' => $v['pembimbing'], 'periode' => $v['periode'],
                'menit' => Kehadiran::menitDisetujui($p, $dari, $sampai),
                'persen' => Kehadiran::hitung($kehadiran->harian($p, $dari, $sampai))['persen'],
                'nilai_akhir' => $final($p)?->nilai_akhir, 'status' => $v['status'],
            ];
        })->all();
    }

    /** Kolom dan baris berkas ekspor. Padanannya untuk pratinjau: frontend/src/lib/ekspor.js. */
    public static function tabel(string $jenis, array $data): array
    {
        if ($jenis === 'kehadiran') {
            return [
                'kolom' => ['Nama', 'NIM', 'Bulan', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa', 'Tanpa check-out'],
                'baris' => array_map(fn ($x) => [
                    $x['nama'], $x['nim'], self::BULAN[(int) substr($x['bulan'], 5, 2) - 1].' '.substr($x['bulan'], 0, 4),
                    $x['hadir'], $x['terlambat'], $x['izin'], $x['sakit'], $x['alpa'], $x['belum_lengkap'],
                ], $data),
            ];
        }
        if ($jenis === 'nilai') {
            $judul = fn ($d) => $d['nama'].' ('.(0 + $d['bobot']).'%)';
            $kriteria = collect($data)->flatMap(fn ($x) => array_map($judul, $x['detail']))->unique()->values()->all();

            return [
                'kolom' => ['Nama', 'NIM', ...$kriteria, 'Nilai akhir', 'Pembimbing'],
                'baris' => array_map(fn ($x) => [
                    $x['nama'], $x['nim'],
                    ...array_map(fn ($k) => collect($x['detail'])->first(fn ($d) => $judul($d) === $k)['skor'] ?? null, $kriteria),
                    $x['nilai_akhir'], $x['pembimbing'],
                ], $data),
            ];
        }

        return [
            'kolom' => ['Nama', 'NIM', 'Universitas', 'Program studi', 'Lokasi penugasan', 'Pembimbing', 'Periode', 'Total jam', 'Kehadiran (%)', 'Nilai akhir', 'Status'],
            'baris' => array_map(fn ($x) => [
                $x['nama'], $x['nim'], $x['universitas'], $x['prodi'], $x['unit_kerja'], $x['pembimbing'], $x['periode'],
                round($x['menit'] / 60, 2), $x['persen'], $x['nilai_akhir'], self::STATUS[$x['status']],
            ], $data),
        ];
    }

    /** Baris kop: perusahaan, judul, rentang periode, tanggal cetak. */
    public static function kop(string $jenis, string $dari, string $sampai): array
    {
        $cetak = 'Dicetak '.self::tanggal(now()->toDateString()).(config('internmon.akun_contoh') ? ' · Demo, berisi data contoh' : '');

        return [config('internmon.perusahaan'), self::JENIS[$jenis], 'Periode '.self::tanggal($dari).' s.d. '.self::tanggal($sampai), $cetak];
    }

    public static function namaBerkas(string $jenis, string $dari, string $sampai, string $ekstensi): string
    {
        return "rekap-{$jenis}_{$dari}_{$sampai}.{$ekstensi}";
    }
}
