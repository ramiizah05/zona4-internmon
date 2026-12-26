<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Penempatan extends Dasar
{
    protected $table = 'penempatan';

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(Peserta::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    /** Pembimbing utama, sekaligus satu-satunya penilai. */
    public function pembimbing(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembimbing_id');
    }

    public function pendamping(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'penempatan_pendamping', 'penempatan_id', 'user_id')->orderBy('users.id');
    }

    public function tampil(): array
    {
        return [
            'id' => $this->id, 'peserta_id' => $this->peserta_id, 'unit_kerja_id' => $this->unit_kerja_id,
            'pembimbing_id' => $this->pembimbing_id, 'pendamping_ids' => $this->pendamping->pluck('id')->all(),
            'mulai' => $this->mulai, 'selesai' => $this->selesai, 'aktif' => $this->aktif,
            'unit_kerja' => $this->unitKerja?->nama, 'pembimbing' => $this->pembimbing?->nama,
            'pendamping' => $this->pendamping->pluck('nama')->all(),
        ];
    }
}
