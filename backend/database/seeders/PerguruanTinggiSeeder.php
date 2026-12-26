<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Unsri dan 10 besar kampus Indonesia di QS World University Rankings 2027, beserta prodi S1, D4, dan D3.
 * Sumber prodi: daftar SNPMB 2025/2026, itb.ac.id untuk ITB. Nama tanpa keterangan jenjang berarti S1.
 */
class PerguruanTinggiSeeder extends Seeder
{
    public function run(): void
    {
        self::isi();
    }

    /** Hanya menambah yang belum ada, jadi data yang sudah diisi admin tidak berubah. */
    public static function isi(): void
    {
        $data = json_decode(file_get_contents(database_path('data/perguruan_tinggi.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($data as $nama => $prodi) {
            DB::table('universitas')->insertOrIgnore(['nama' => $nama]);
            $id = DB::table('universitas')->where('nama', $nama)->value('id');
            DB::table('program_studi')->insertOrIgnore(array_map(fn ($p) => ['universitas_id' => $id, 'nama' => $p], $prodi));
        }
    }
}
