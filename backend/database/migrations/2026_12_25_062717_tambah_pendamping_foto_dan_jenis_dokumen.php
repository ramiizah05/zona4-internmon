<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // penempatan.pembimbing_id tetap pembimbing utama sekaligus penilai; yang lain dicatat di sini.
        Schema::create('penempatan_pendamping', function (Blueprint $table) {
            $table->foreignId('penempatan_id')->constrained('penempatan')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->primary(['penempatan_id', 'user_id']);
        });
        DB::table('penempatan_pendamping')->insertUsing(
            ['penempatan_id', 'user_id'],
            DB::table('penempatan')->whereNotNull('pembimbing_pengganti_id')->select('id', 'pembimbing_pengganti_id'),
        );
        Schema::table('penempatan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pembimbing_pengganti_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('foto_id')->nullable()->constrained('files')->nullOnDelete();
        });

        Schema::table('dokumen', function (Blueprint $table) {
            $table->enum('jenis', ['surat_pengantar', 'proposal', 'laporan_akhir', 'presentasi', 'foto', 'lainnya'])->change();
        });

        // Peserta mendaftar langsung tanpa persetujuan. Tabel lama dibiarkan kalau masih ada yang menunggu.
        if (! DB::table('pendaftaran')->where('status', 'diajukan')->exists()) {
            Schema::drop('pendaftaran');
        }
    }

    public function down(): void
    {
        Schema::table('dokumen', function (Blueprint $table) {
            $table->enum('jenis', ['surat_pengantar', 'proposal', 'laporan_akhir', 'lainnya'])->change();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('foto_id');
        });
        Schema::table('penempatan', function (Blueprint $table) {
            $table->foreignId('pembimbing_pengganti_id')->nullable()->after('pembimbing_id')->constrained('users');
        });
        Schema::drop('penempatan_pendamping');
    }
};
