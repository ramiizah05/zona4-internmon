<?php

namespace App\Http\Controllers\Api\Aktivitas;

use App\Http\Controllers\Controller;
use App\Models\Jurnal;
use App\Support\Daftar;
use Illuminate\Http\Request;

class TimesheetController extends Controller
{
    public function index(Request $request)
    {
        $p = $this->pesertaDipilih($request);
        $bulan = Daftar::teks($request, 'bulan');

        return $this->data($p->jurnal()->where('status', 'disetujui')->with('kegiatan')->orderBy('tanggal')->get()
            ->filter(fn (Jurnal $j) => $bulan === '' || str_starts_with($j->tanggal, $bulan))
            ->map(fn (Jurnal $j) => ['tanggal' => $j->tanggal, 'menit' => $j->menit(), 'kegiatan' => $j->kegiatan->count()])
            ->values());
    }
}
