<?php

namespace App\Console\Commands;

use App\Models\Berkas;
use App\Models\Feedback;
use App\Models\Jurnal;
use App\Models\Kegiatan;
use App\Models\Notifikasi;
use App\Models\Peserta;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Batas simpan data pribadi (UU 27/2022). Lama simpan masih perlu dikonfirmasi ke perusahaan. */
class AnonimkanPeserta extends Command
{
    protected $signature = 'peserta:anonimkan {--tahun=2 : Lama data disimpan setelah program selesai} {--jalankan : Benar-benar mengubah data}';

    protected $description = 'Anonimkan peserta arsip yang melewati batas simpan data';

    public function handle(): int
    {
        $tahun = (int) $this->option('tahun');
        if ($tahun < 1) {
            $this->error('--tahun minimal 1.');

            return self::FAILURE;
        }
        $target = Peserta::where('status', 'diarsipkan')->whereNull('dianonimkan_pada')
            ->where('selesai_pada', '<=', now()->subYears($tahun))->with('user')->get();
        if (! $this->option('jalankan')) {
            $this->info("{$target->count()} peserta melewati batas $tahun tahun. Tambahkan --jalankan untuk menganonimkan (tidak bisa dibatalkan).");

            return self::SUCCESS;
        }
        foreach ($target as $p) {
            $this->anonimkan($p);
        }
        $this->info("{$target->count()} peserta dianonimkan.");

        return self::SUCCESS;
    }

    private function anonimkan(Peserta $p): void
    {
        $nama = $p->user->nama;
        $berkas = Berkas::where('pemilik_id', $p->user_id)
            ->orWhereIn('id', $p->dokumen()->pluck('file_id'))
            ->orWhereIn('id', DB::table('lampiran')->whereIn('jurnal_id', $p->jurnal()->pluck('id'))->pluck('file_id'))
            ->get();

        DB::transaction(function () use ($p, $nama, $berkas) {
            $jurnal = $p->jurnal()->pluck('id');
            $p->dokumen()->delete();
            DB::table('lampiran')->whereIn('file_id', $berkas->pluck('id'))->delete();
            Berkas::whereIn('id', $berkas->pluck('id'))->delete();
            Kegiatan::whereIn('jurnal_id', $jurnal)->update(['uraian' => '-']);
            Jurnal::whereIn('id', $jurnal)->update(['catatan_pembimbing' => null, 'riwayat' => '[]']);
            $p->milestone()->update(['judul' => '-']);
            $p->izin()->update(['alasan' => '-', 'catatan' => null]);
            Feedback::where('peserta_id', $p->id)->delete();
            Notifikasi::where('user_id', $p->user_id)->orWhere('tautan', "/bimbingan/{$p->id}")
                ->orWhere('isi', 'like', '%'.addcslashes($nama, '%_\\').'%')->delete();
            User::whereKey($p->user_id)->update([
                'nama' => "Peserta anonim {$p->id}", 'email' => "anonim-{$p->user_id}@dihapus.invalid",
                'telepon' => '', 'aktif' => false, 'password' => bcrypt(Str::random(40)),
            ]);
            DB::table('sessions')->where('user_id', $p->user_id)->delete();
            $p->update(['nim' => "ANON{$p->id}", 'dianonimkan_pada' => now()]);
        });
        foreach ($berkas as $b) {
            Storage::disk('local')->delete($b->path);
        }
    }
}
