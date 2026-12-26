<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kegiatan extends Dasar
{
    protected $table = 'kegiatan';

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    public function tampil(): array
    {
        return [
            'uraian' => $this->uraian, 'jam_mulai' => substr($this->jam_mulai, 0, 5), 'jam_selesai' => substr($this->jam_selesai, 0, 5),
            'milestone_id' => $this->milestone_id, 'milestone' => $this->milestone?->judul,
        ];
    }
}
