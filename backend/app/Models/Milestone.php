<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Milestone extends Dasar
{
    protected $table = 'milestone';

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(Peserta::class);
    }

    public function tampil(): array
    {
        return $this->only(['id', 'peserta_id', 'judul', 'target_tanggal', 'progress']);
    }
}
