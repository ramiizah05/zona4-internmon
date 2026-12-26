<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Unit kerja kini tampil sebagai "Lokasi penugasan": cukup diisi nama, dan namanya tidak boleh kembar. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->string('kode', 20)->nullable()->change();
            $table->unique('nama');
        });
    }

    public function down(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->dropUnique(['nama']);
            $table->string('kode', 20)->nullable(false)->change();
        });
    }
};
