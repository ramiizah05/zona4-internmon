<?php

namespace App\Models;

class Berkas extends Dasar
{
    protected $table = 'files';

    public function tampil(): array
    {
        return $this->only(['id', 'nama_file', 'ukuran', 'mime', 'pemilik_id']);
    }
}
