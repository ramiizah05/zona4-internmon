<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class BuatAdmin extends Command
{
    protected $signature = 'admin:buat {email} {nama}';

    protected $description = 'Buat akun Admin pertama (untuk pemakaian dengan data asli)';

    public function handle(): int
    {
        $email = User::normalEmail($this->argument('email'));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) {
            $this->error('Email tidak valid atau sudah dipakai.');

            return self::FAILURE;
        }
        $sandi = User::sandiSementara();
        User::create(['nama' => $this->argument('nama'), 'email' => $email, 'role' => 'admin', 'password' => $sandi]);
        $this->info("Akun dibuat. Password sementara (hanya ditampilkan sekali): $sandi");

        return self::SUCCESS;
    }
}
