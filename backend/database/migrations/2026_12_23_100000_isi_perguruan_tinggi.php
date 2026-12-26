<?php

use Database\Seeders\PerguruanTinggiSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Menambah kampus dan prodi ke database yang sudah berisi; database baru diisi DatabaseSeeder. */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('universitas')->exists()) {
            PerguruanTinggiSeeder::isi();
        }
    }

    public function down(): void
    {
        // Kampus dan prodinya mungkin sudah dipakai peserta, jadi tidak dihapus.
    }
};
