<?php

namespace App\Models;

class HariLibur extends Dasar
{
    protected $table = 'hari_libur';

    /** @return array<string, true> */
    public static function peta(): array
    {
        return array_fill_keys(self::pluck('tanggal')->all(), true);
    }
}
