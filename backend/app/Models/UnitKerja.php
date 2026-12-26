<?php

namespace App\Models;

class UnitKerja extends Dasar
{
    protected $table = 'unit_kerja';

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float'];
    }

    /** Area absensi; null kalau titiknya belum diatur admin. */
    public function area(): ?array
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }

        return [
            'nama' => $this->nama, 'latitude' => $this->latitude, 'longitude' => $this->longitude,
            'radius' => config('internmon.radius_absensi_meter'),
        ];
    }
}
