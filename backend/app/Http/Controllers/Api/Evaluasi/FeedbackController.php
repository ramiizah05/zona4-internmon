<?php

namespace App\Http\Controllers\Api\Evaluasi;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Models\Peserta;
use App\Support\Aturan;
use App\Support\Gagal;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    private function tampil(Feedback $f): array
    {
        return [
            ...$f->only(['id', 'peserta_id', 'penulis_id', 'isi']),
            'dibuat_at' => Aturan::iso($f->dibuat_at), 'penulis' => $f->penulis?->nama, 'foto' => $f->penulis?->alamatFoto(),
        ];
    }

    public function index(Peserta $peserta)
    {
        $this->terjangkau($peserta);

        return $this->data($peserta->feedback()->with('penulis')->latest('id')->get()->map(fn ($f) => $this->tampil($f)));
    }

    public function store(Request $request, Peserta $peserta)
    {
        $this->terjangkau($peserta);
        $isi = is_string($request->input('isi')) ? trim($request->input('isi')) : '';
        if ($isi === '' || mb_strlen($isi) > 3000) {
            Gagal::salah(['isi' => $isi === '' ? 'Feedback tidak boleh kosong.' : 'Feedback terlalu panjang.']);
        }
        $f = Feedback::create(['peserta_id' => $peserta->id, 'penulis_id' => $request->user()->id, 'isi' => $isi, 'dibuat_at' => Aturan::sekarang()]);

        return $this->dibuat($this->tampil($f));
    }
}
