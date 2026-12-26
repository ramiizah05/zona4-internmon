<?php

namespace App\Models;

use App\Support\Aturan;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Izin extends Dasar
{
    protected $table = 'izin';

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(Peserta::class);
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function tampil(): array
    {
        return [
            'id' => $this->id, 'peserta_id' => $this->peserta_id, 'jenis' => $this->jenis, 'mulai' => $this->mulai,
            'selesai' => $this->selesai, 'alasan' => $this->alasan, 'status' => $this->status, 'catatan' => $this->catatan ?? '',
            'diputuskan_oleh' => $this->diputuskan_oleh, 'dibuat_at' => Aturan::iso($this->dibuat_at),
        ];
    }
}
