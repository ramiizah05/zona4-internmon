<?php

namespace Database\Seeders;

use App\Models\KriteriaPenilaian;
use App\Models\UnitKerja;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Field Zona 4 dan areanya. Titik absensi yang belum diketahui diisi admin lewat web. */
    public const LOKASI = [
        ['nama' => 'PEP Prabumulih Field', 'wilayah' => 'Prabumulih', 'latitude' => -3.4399872, 'longitude' => 104.2294182],
        ['nama' => 'PEP Limau Field', 'wilayah' => 'Muara Enim'],
        ['nama' => 'PEP Adera Field', 'wilayah' => 'PALI'],
        ['nama' => 'PEP Pendopo Field', 'wilayah' => 'Sumatera Selatan'],
        ['nama' => 'PEP Ramba Field', 'wilayah' => 'Musi Banyuasin'],
        ['nama' => 'PHE Ogan Komering Field', 'wilayah' => 'OKU'],
        ['nama' => 'PHE Raja Tempirai Field', 'wilayah' => 'PALI'],
    ];

    public function run(): void
    {
        // Data contoh hanya diisi dalam mode demo (AKUN_CONTOH=true).
        if (! config('internmon.akun_contoh')) {
            if (! UnitKerja::exists()) {
                foreach (self::LOKASI as $lokasi) {
                    UnitKerja::create($lokasi);
                }
            }
            // Universitas dan program studi diisi admin.
            if (! KriteriaPenilaian::exists()) {
                KriteriaPenilaian::insert(KriteriaPenilaian::FORMULIR);
            }
            $this->command?->warn('Mode demo tidak aktif. Buat akun admin: php artisan admin:buat email "Nama"');

            return;
        }
        $this->call(DemoSeeder::class);
    }
}
