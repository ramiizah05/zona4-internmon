<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Lokasi penugasan menjadi tujuh field Zona 4. ICT (di Prabumulih) menjadi PEP Prabumulih Field; HC digabung ke sana. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->string('wilayah', 100)->nullable()->after('nama');
        });

        // Database baru diisi DatabaseSeeder.
        if (! DB::table('unit_kerja')->exists()) {
            return;
        }
        $prabumulih = DatabaseSeeder::LOKASI[0];
        $ict = DB::table('unit_kerja')->where('nama', 'ICT')->value('id');
        if ($ict && ! DB::table('unit_kerja')->where('nama', $prabumulih['nama'])->exists()) {
            DB::table('unit_kerja')->where('id', $ict)->update(['nama' => $prabumulih['nama'], 'wilayah' => $prabumulih['wilayah']]);
        }
        foreach (DatabaseSeeder::LOKASI as $lokasi) {
            if (! DB::table('unit_kerja')->where('nama', $lokasi['nama'])->exists()) {
                DB::table('unit_kerja')->insert($lokasi);
            }
        }
        $tujuan = DB::table('unit_kerja')->where('nama', $prabumulih['nama'])->value('id');
        foreach (DB::table('unit_kerja')->whereIn('nama', ['ICT', 'HC'])->pluck('id') as $lama) {
            DB::table('users')->where('unit_kerja_id', $lama)->update(['unit_kerja_id' => $tujuan]);
            DB::table('penempatan')->where('unit_kerja_id', $lama)->update(['unit_kerja_id' => $tujuan]);
            DB::table('unit_kerja')->where('id', $lama)->delete();
        }
    }

    public function down(): void
    {
        // Lokasi lama tidak dikembalikan; pakai cadangan database kalau diperlukan.
        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->dropColumn('wilayah');
        });
    }
};
