<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kriteria_penilaian', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->decimal('bobot', 5, 2);
            $table->boolean('aktif')->default(true);
        });

        Schema::create('penilaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_id')->unique()->constrained('peserta');
            $table->foreignId('pembimbing_id')->constrained('users');
            $table->decimal('nilai_akhir', 5, 2)->default(0);
            $table->enum('status', ['draft', 'difinalisasi'])->default('draft');
            $table->dateTime('difinalisasi_at')->nullable();
        });

        // Nama dan bobot disalin supaya nilai final tidak berubah saat kriteria diubah.
        Schema::create('penilaian_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penilaian_id')->constrained('penilaian')->cascadeOnDelete();
            $table->foreignId('kriteria_id')->constrained('kriteria_penilaian');
            $table->string('nama', 150);
            $table->decimal('bobot', 5, 2);
            $table->decimal('skor', 5, 2)->nullable();
        });

        Schema::create('feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_id')->constrained('peserta');
            $table->foreignId('penulis_id')->constrained('users');
            $table->text('isi');
            $table->dateTime('dibuat_at');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('judul', 150);
            $table->text('isi');
            $table->string('tautan', 190);
            $table->boolean('dibaca')->default(false);
            $table->dateTime('dibuat_at');
            $table->index(['user_id', 'dibaca']);
        });

        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->string('nama', 150);
            $table->string('aksi', 100);
            $table->unsignedBigInteger('peserta_id')->nullable()->index();
            $table->unsignedBigInteger('objek_user_id')->nullable()->index();
            $table->text('lama')->nullable();
            $table->text('baru')->nullable();
            $table->dateTime('at');
        });

        // Ekspor besar yang dikerjakan antrean.
        Schema::create('ekspor', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users');
            $table->enum('status', ['diproses', 'selesai', 'gagal'])->default('diproses');
            $table->string('nama_file');
            $table->string('path')->nullable();
            $table->dateTime('dibuat_at');
        });
    }

    public function down(): void
    {
        foreach (['ekspor', 'audit_log', 'notifications', 'feedback', 'penilaian_detail', 'penilaian', 'kriteria_penilaian'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
