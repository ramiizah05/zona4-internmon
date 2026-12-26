<?php

namespace App\Models;

class PenilaianDetail extends Dasar
{
    protected $table = 'penilaian_detail';

    protected function casts(): array
    {
        return ['bobot' => 'float', 'skor' => 'float'];
    }

    public function tampil(): array
    {
        return $this->only(['kriteria_id', 'kelompok', 'nama', 'bobot', 'skor']);
    }
}
