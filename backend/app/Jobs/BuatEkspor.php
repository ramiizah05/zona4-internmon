<?php

namespace App\Jobs;

use App\Models\Ekspor;
use App\Models\User;
use App\Services\PembuatLaporan;
use App\Services\Rekap;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/** Ekspor dengan banyak baris dikerjakan antrean supaya permintaan tidak time out. */
class BuatEkspor implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public int $tries = 1;

    public function __construct(public string $eksporId, public array $filter, public string $format) {}

    public function handle(): void
    {
        $e = Ekspor::findOrFail($this->eksporId);
        // Hak akses dihitung ulang saat dikerjakan, mengikuti peran pemintanya.
        $data = Rekap::data(User::findOrFail($e->user_id), $this->filter);
        $isi = PembuatLaporan::buat($this->format, $this->filter['jenis'], Rekap::tabel($this->filter['jenis'], $data),
            $this->filter['dari'], $this->filter['sampai']);
        $path = "ekspor/{$e->id}.{$this->format}";
        Storage::disk('local')->put($path, $isi);
        $e->update(['status' => 'selesai', 'path' => $path]);
    }

    public function failed(): void
    {
        Ekspor::whereKey($this->eksporId)->update(['status' => 'gagal']);
    }
}
