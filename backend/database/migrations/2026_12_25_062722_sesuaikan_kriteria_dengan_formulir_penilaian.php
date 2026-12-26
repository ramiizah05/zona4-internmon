<?php

use App\Models\KriteriaPenilaian;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Kriteria mengikuti Formulir Penilaian PKL/TA. Nilai yang sudah final tetap memakai salinan kriteria lamanya. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['kriteria_penilaian', 'penilaian_detail'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->string('kelompok', 20)->nullable();
            });
        }
        Schema::table('penilaian', function (Blueprint $table) {
            $table->string('judul')->nullable();
            $table->text('catatan')->nullable();
        });

        // Database baru diisi seeder.
        if (DB::table('kriteria_penilaian')->exists()) {
            DB::table('kriteria_penilaian')->update(['aktif' => false]);
            DB::table('kriteria_penilaian')->insert(KriteriaPenilaian::FORMULIR);
        }
    }

    public function down(): void
    {
        Schema::table('penilaian', function (Blueprint $table) {
            $table->dropColumn(['judul', 'catatan']);
        });
        foreach (['kriteria_penilaian', 'penilaian_detail'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropColumn('kelompok');
            });
        }
    }
};
