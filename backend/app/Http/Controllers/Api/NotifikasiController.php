<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Support\Daftar;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $milik = Notifikasi::query()->where('user_id', $request->user()->id);
        $belum = (clone $milik)->where('dibaca', false)->count();
        $hasil = Daftar::dariQuery($request, $milik, ['dibuat_at'], '-dibuat_at', fn (Notifikasi $n) => $n->tampil());
        $hasil['meta']['belum_dibaca'] = $belum;

        return response()->json($hasil);
    }

    public function baca(Request $request)
    {
        $id = $request->input('id');
        Notifikasi::where('user_id', $request->user()->id)
            ->when(is_numeric($id), fn ($q) => $q->where('id', (int) $id))
            ->update(['dibaca' => true]);

        return $this->data(null);
    }
}
