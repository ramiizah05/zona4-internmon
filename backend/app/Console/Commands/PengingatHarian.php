<?php

namespace App\Console\Commands;

use App\Models\Notifikasi;
use App\Models\Peserta;
use App\Services\Kehadiran;
use App\Support\Aturan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class PengingatHarian extends Command
{
    protected $signature = 'pengingat:harian';

    protected $description = 'Notifikasi tenggat milestone (H-3) dan jurnal kosong dua hari kerja';

    public function handle(Kehadiran $kehadiran): int
    {
        $hari = Aturan::hariIni();
        // Aman dijalankan berkali-kali: notifikasi hanya dibuat sekali per hari.
        if (! Cache::add("pengingat:$hari", true, now()->addDays(2))) {
            $this->info('Pengingat hari ini sudah dikirim.');

            return self::SUCCESS;
        }
        $lalu = [];
        for ($t = Aturan::tambahHari($hari, -1); count($lalu) < 2; $t = Aturan::tambahHari($t, -1)) {
            if (Aturan::hariKerja($t, $kehadiran->libur())) {
                $lalu[] = $t;
            }
        }

        $aktif = Peserta::where('status', 'aktif')->whereHas('penempatanAktif')
            ->with(['user', 'penempatanAktif.pembimbing', 'penempatanAktif.pendamping', 'milestone', 'izin', 'jurnal'])->get();
        foreach ($aktif as $p) {
            $t = $p->penempatanAktif;
            $nama = $p->user->nama;

            foreach ($p->milestone->where('progress', '<', 100)->where('target_tanggal', Aturan::tambahHari($hari, 3)) as $m) {
                Notifikasi::kirim($p->user_id, 'Milestone mendekati tenggat', "\"{$m->judul}\" jatuh tempo tiga hari lagi.", '/progress');
                $p->kabariPembimbing('Milestone mendekati tenggat', "\"{$m->judul}\" milik $nama jatuh tempo tiga hari lagi.", "/bimbingan/{$p->id}");
            }

            $kosong = collect($lalu)->every(fn ($h) => $h >= $t->mulai && $h <= $t->selesai
                && ! $p->izin->contains(fn ($i) => $i->status === 'diterima' && $i->mulai <= $h && $h <= $i->selesai)
                && ! $p->jurnal->contains('tanggal', $h));
            if ($kosong) {
                Notifikasi::kirim($p->user_id, 'Jurnal belum diisi', 'Anda belum mengisi jurnal dua hari kerja terakhir.', '/jurnal');
                $p->kabariPembimbing('Jurnal belum diisi', "$nama belum mengisi jurnal dua hari kerja terakhir.", "/bimbingan/{$p->id}");
            }
        }
        $this->info("Pengingat diperiksa untuk {$aktif->count()} peserta.");

        return self::SUCCESS;
    }
}
