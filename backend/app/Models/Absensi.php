<?php

namespace App\Models;

class Absensi extends Dasar
{
    protected $table = 'absensi';

    public function tampil(): array
    {
        return [
            'id' => $this->id, 'peserta_id' => $this->peserta_id, 'tanggal' => $this->tanggal,
            'check_in' => substr($this->check_in, 0, 5),
            'check_out' => $this->check_out ? substr($this->check_out, 0, 5) : null,
            'status' => $this->status,
        ];
    }
}
