<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Calon peserta belum punya akun; akunnya baru dibuat saat pendaftaran diterima.
        Schema::create('pendaftaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('email', 190)->index();
            $table->string('telepon', 20);
            $table->string('password');
            $table->string('nim', 20)->index();
            $table->foreignId('prodi_id')->constrained('program_studi');
            $table->foreignId('periode_id')->constrained('periode');
            $table->enum('jenis', ['KP', 'TA']);
            $table->json('surat');
            $table->enum('status', ['diajukan', 'diterima', 'ditolak'])->default('diajukan')->index();
            $table->text('catatan')->nullable();
            $table->foreignId('peserta_id')->nullable()->constrained('peserta');
            $table->dateTime('dibuat_at');
            $table->dateTime('diputuskan_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftaran');
    }
};
