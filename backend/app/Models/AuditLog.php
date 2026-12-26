<?php

namespace App\Models;

use App\Support\Aturan;

class AuditLog extends Dasar
{
    protected $table = 'audit_log';

    public static function catat(string $aksi, array $objek = [], ?string $lama = null, ?string $baru = null): void
    {
        $aku = auth()->user();
        self::create([
            'user_id' => $aku?->id, 'nama' => $aku?->nama ?? 'Sistem', 'aksi' => $aksi,
            ...$objek, 'lama' => $lama, 'baru' => $baru, 'at' => Aturan::sekarang(),
        ]);
    }

    public function tampil(): array
    {
        return [...$this->only(['id', 'user_id', 'nama', 'aksi', 'peserta_id', 'objek_user_id', 'lama', 'baru']), 'at' => Aturan::iso($this->at)];
    }
}
