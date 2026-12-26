<?php

namespace App\Http\Controllers\Api\Aktivitas;

use App\Http\Controllers\Controller;
use App\Models\Berkas;
use App\Services\Unggahan;
use App\Support\Aturan;
use App\Support\Gagal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class BerkasController extends Controller
{
    public function store(Request $request)
    {
        $request->validate(['file' => Unggahan::aturan()], Unggahan::pesan('file'));
        $berkas = Berkas::create([
            ...Unggahan::simpan($request->file('file'), $request->user()->nama), 'pemilik_id' => $request->user()->id, 'dibuat_at' => Aturan::sekarang(),
        ]);

        return $this->dibuat($berkas->tampil());
    }

    /** Satu-satunya jalan mengambil berkas; tidak ada URL publik. */
    public function show(Berkas $berkas)
    {
        Gate::authorize('lihat', $berkas);
        if (! Storage::disk('local')->exists($berkas->path)) {
            Gagal::tolak(404, 'Isi berkas tidak ditemukan di server.');
        }

        return Storage::disk('local')->download($berkas->path, $berkas->nama_file, ['Content-Type' => $berkas->mime]);
    }
}
