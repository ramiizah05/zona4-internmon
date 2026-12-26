<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\HariLibur;
use App\Models\Peserta;
use App\Support\Aturan;

/** Buat satu objek per permintaan: daftar hari libur dibaca sekali. */
class Kehadiran
{
    private ?array $libur = null;

    public function libur(): array
    {
        return $this->libur ??= HariLibur::peta();
    }

    /**
     * Status kehadiran per hari selama masa penempatan sampai hari ini.
     * Absensi tanpa check-out "belum_lengkap"; hari kerja kosong menjadi izin, sakit, atau alpa.
     */
    public function harian(Peserta $p, ?string $dari = null, ?string $sampai = null): array
    {
        $p->loadMissing(['penempatanAktif', 'absensi', 'izin']);
        $t = $p->penempatanAktif;
        if (! $t) {
            return [];
        }
        $hari = Aturan::hariIni();
        $awal = $dari && $dari > $t->mulai ? $dari : $t->mulai;
        $akhir = min(array_filter([$sampai, $t->selesai, $hari]));
        if ($awal > $akhir) {
            return [];
        }
        $absensi = $p->absensi->keyBy('tanggal');
        $izin = $p->izin->where('status', 'diterima');

        $hasil = [];
        foreach (Aturan::rentangTanggal($awal, $akhir) as $tanggal) {
            /** @var Absensi|null $a */
            if ($a = $absensi->get($tanggal)) {
                $baris = $a->tampil();
                if (! $a->check_out && $tanggal !== $hari) {
                    $baris['status'] = 'belum_lengkap';
                }
                $hasil[] = $baris;

                continue;
            }
            if (! Aturan::hariKerja($tanggal, $this->libur())) {
                continue;
            }
            $iz = $izin->first(fn ($i) => $i->mulai <= $tanggal && $tanggal <= $i->selesai);
            if ($iz) {
                $hasil[] = ['id' => null, 'tanggal' => $tanggal, 'status' => $iz->jenis];
            } elseif ($tanggal < $hari) {
                $hasil[] = ['id' => null, 'tanggal' => $tanggal, 'status' => 'alpa'];
            }
        }

        return $hasil;
    }

    /** Hari kerja tanpa check-in: jurnalnya belum boleh diajukan atau disetujui. */
    public function tanpaAbsensi(Peserta $p, string $tanggal): bool
    {
        return Aturan::hariKerja($tanggal, $this->libur()) && ! $p->absensi()->where('tanggal', $tanggal)->exists();
    }

    /** Hari tanpa check-out ikut menjadi pembagi, tetapi baru dihitung hadir setelah dikoreksi pembimbing. */
    public static function hitung(array $hari): array
    {
        $n = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0, 'belum_lengkap' => 0];
        foreach ($hari as $h) {
            $n[$h['status']]++;
        }
        $total = array_sum($n);

        return [...$n, 'persen' => $total ? round(($n['hadir'] + $n['terlambat']) / $total * 1000) / 10 : null];
    }

    /** Timesheet: hanya jurnal yang disetujui. */
    public static function menitDisetujui(Peserta $p, ?string $dari = null, ?string $sampai = null): int
    {
        $p->loadMissing('jurnal.kegiatan');

        return $p->jurnal
            ->filter(fn ($j) => $j->status === 'disetujui' && (! $dari || $j->tanggal >= $dari) && (! $sampai || $j->tanggal <= $sampai))
            ->sum(fn ($j) => $j->menit());
    }
}
