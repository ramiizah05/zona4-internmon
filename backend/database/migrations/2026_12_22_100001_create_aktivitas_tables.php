<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Izin, sakit, dan alpa tidak disimpan di sini; dihitung dari tabel izin dan hari kerja.
        Schema::create('absensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_id')->constrained('peserta');
            $table->date('tanggal');
            $table->time('check_in');
            $table->time('check_out')->nullable();
            $table->enum('status', ['hadir', 'terlambat']);
            $table->unique(['peserta_id', 'tanggal']);
        });

        Schema::create('milestone', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_id')->constrained('peserta');
            $table->string('judul', 200);
            $table->date('target_tanggal');
            $table->unsignedTinyInteger('progress')->default(0);
        });

        Schema::create('jurnal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_id')->constrained('peserta');
            $table->date('tanggal');
            $table->enum('status', ['draft', 'diajukan', 'perlu_revisi', 'disetujui'])->default('draft');
            $table->text('catatan_pembimbing')->nullable();
            $table->foreignId('validator_id')->nullable()->constrained('users');
            $table->dateTime('divalidasi_at')->nullable();
            $table->unsignedSmallInteger('jumlah_revisi')->default(0);
            $table->json('riwayat');
            $table->unique(['peserta_id', 'tanggal']);
            $table->index('status');
        });

        Schema::create('kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jurnal_id')->constrained('jurnal')->cascadeOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained('milestone')->nullOnDelete();
            $table->text('uraian');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
        });

        Schema::create('lampiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jurnal_id')->constrained('jurnal')->cascadeOnDelete();
            $table->foreignId('file_id')->constrained('files');
            $table->unique(['jurnal_id', 'file_id']);
        });

        Schema::create('izin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_id')->constrained('peserta');
            $table->enum('jenis', ['izin', 'sakit']);
            $table->date('mulai');
            $table->date('selesai');
            $table->text('alasan');
            $table->enum('status', ['diajukan', 'diterima', 'ditolak'])->default('diajukan');
            $table->text('catatan')->nullable();
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users');
            $table->dateTime('dibuat_at');
        });
    }

    public function down(): void
    {
        foreach (['izin', 'lampiran', 'kegiatan', 'jurnal', 'milestone', 'absensi'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
