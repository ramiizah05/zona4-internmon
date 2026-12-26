<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Titik pusat area absensi tiap lokasi penugasan. Radiusnya di config/internmon.php. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });

        // Database yang sudah berisi; database baru diisi DatabaseSeeder.
        DB::table('unit_kerja')->where('nama', 'ICT')->update(['latitude' => -3.4399872, 'longitude' => 104.2294182]);
        DB::table('unit_kerja')->where('nama', 'HC')->update(['latitude' => -3.4398376, 'longitude' => 104.2282569]);
    }

    public function down(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};
