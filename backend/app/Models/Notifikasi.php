<?php

namespace App\Models;

use App\Support\Aturan;

class Notifikasi extends Dasar
{
    protected $table = 'notifications';

    protected function casts(): array
    {
        return ['dibaca' => 'boolean'];
    }

    public static function kirim(?int $userId, string $judul, string $isi, string $tautan): void
    {
        if ($userId) {
            self::create(['user_id' => $userId, 'judul' => $judul, 'isi' => $isi, 'tautan' => $tautan, 'dibuat_at' => Aturan::sekarang()]);
        }
    }

    public function tampil(): array
    {
        return [...$this->only(['id', 'user_id', 'judul', 'isi', 'tautan', 'dibaca']), 'dibuat_at' => Aturan::iso($this->dibuat_at)];
    }
}
