<?php

use App\Models\User;
use App\Services\Akun;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Dashboard analitik koordinator pindah ke admin, jadi akunnya dihapus, bukan dinaikkan menjadi admin. */
    public function up(): void
    {
        User::where('role', 'koordinator')->get()->each(fn (User $u) => Akun::hapus($u));
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'pembimbing', 'peserta'])->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'pembimbing', 'peserta', 'koordinator'])->change();
        });
    }
};
