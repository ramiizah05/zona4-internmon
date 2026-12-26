<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;

class KriteriaPenilaian extends Dasar
{
    protected $table = 'kriteria_penilaian';

    public const KELOMPOK = ['presentasi' => 'Presentasi', 'materi' => 'Materi & inisiatif'];

    /** Unsur di Formulir Penilaian PKL/TA. Bobot di formulir berjumlah 10 per kelompok; di sini 50%, jadi dikali 5. */
    public const FORMULIR = [
        ['kelompok' => 'presentasi', 'nama' => 'Penampilan', 'bobot' => 5],
        ['kelompok' => 'presentasi', 'nama' => 'Penggunaan waktu', 'bobot' => 5],
        ['kelompok' => 'presentasi', 'nama' => 'Penggunaan bahasa', 'bobot' => 10],
        ['kelompok' => 'presentasi', 'nama' => 'Penggunaan sarana presentasi', 'bobot' => 5],
        ['kelompok' => 'presentasi', 'nama' => 'Penguasaan materi', 'bobot' => 25],
        ['kelompok' => 'materi', 'nama' => 'Kualitas materi', 'bobot' => 20],
        ['kelompok' => 'materi', 'nama' => 'Inisiatif & inovasi', 'bobot' => 30],
    ];

    protected function casts(): array
    {
        return ['bobot' => 'float', 'aktif' => 'boolean'];
    }

    /** Urutannya mengikuti formulir: presentasi dulu, lalu materi & inisiatif. */
    public static function berlaku(): Collection
    {
        return self::where('aktif', true)->orderByDesc('kelompok')->orderBy('id')->get();
    }
}
