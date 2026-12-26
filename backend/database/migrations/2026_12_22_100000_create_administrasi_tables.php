<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('universitas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150)->unique();
        });

        Schema::create('program_studi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('universitas_id')->constrained('universitas');
            $table->string('nama', 150);
            $table->unique(['universitas_id', 'nama']);
        });

        Schema::create('unit_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('kode', 20)->unique();
        });

        // Status periode dihitung dari tanggal, jadi tidak disimpan.
        Schema::create('periode', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150)->unique();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
        });

        Schema::create('hari_libur', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->string('nama', 150);
        });

        Schema::create('peserta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users');
            $table->string('nim', 20)->unique();
            $table->foreignId('prodi_id')->constrained('program_studi');
            $table->foreignId('periode_id')->constrained('periode');
            $table->enum('jenis', ['KP', 'TA']);
            $table->enum('status', ['aktif', 'selesai', 'diarsipkan'])->default('aktif');
            $table->dateTime('selesai_pada')->nullable();
            $table->dateTime('dianonimkan_pada')->nullable();
        });

        Schema::create('penempatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_id')->constrained('peserta');
            $table->foreignId('unit_kerja_id')->constrained('unit_kerja');
            $table->foreignId('pembimbing_id')->constrained('users');
            $table->foreignId('pembimbing_pengganti_id')->nullable()->constrained('users');
            $table->date('mulai');
            $table->date('selesai');
            $table->boolean('aktif')->default(true);
            // Menjamin satu peserta hanya punya satu penempatan aktif.
            $table->unsignedBigInteger('kunci_aktif')->nullable()->virtualAs('case when aktif = 1 then peserta_id end')->unique();
        });

        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemilik_id')->constrained('users');
            $table->string('nama_file');
            $table->unsignedInteger('ukuran');
            $table->string('mime', 100);
            $table->string('path');
            $table->dateTime('dibuat_at');
        });

        Schema::create('dokumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_id')->constrained('peserta');
            $table->enum('jenis', ['surat_pengantar', 'proposal', 'laporan_akhir', 'lainnya']);
            $table->foreignId('file_id')->constrained('files');
            $table->enum('status', ['diunggah', 'diverifikasi', 'ditolak'])->default('diunggah');
            $table->text('catatan')->nullable();
            $table->dateTime('dibuat_at');
        });
    }

    public function down(): void
    {
        foreach (['dokumen', 'files', 'penempatan', 'peserta', 'hari_libur', 'periode', 'unit_kerja', 'program_studi', 'universitas'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
