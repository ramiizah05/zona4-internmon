<?php

namespace App\Http\Controllers\Api\Aktivitas;

use App\Http\Controllers\Controller;
use App\Models\Milestone;
use Illuminate\Http\Request;

class MilestoneController extends Controller
{
    public function index(Request $request)
    {
        return $this->data($this->pesertaDipilih($request)->milestone()->orderBy('target_tanggal')->orderBy('id')->get()->map->tampil());
    }

    private function isian(Request $request): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'target_tanggal' => ['required', 'date_format:Y-m-d'],
            'progress' => ['nullable', 'integer', 'between:0,100'],
        ], [
            'judul.required' => 'Judul wajib diisi.', 'judul.*' => 'Judul terlalu panjang.',
            'target_tanggal.*' => 'Target tanggal wajib diisi.', 'progress.*' => 'Isi angka bulat 0–100.',
        ]);

        return [...$data, 'progress' => (int) ($data['progress'] ?? 0)];
    }

    public function store(Request $request)
    {
        $p = $this->pesertaDipilih($request)->pastikanAktif();

        return $this->dibuat(Milestone::create([...$this->isian($request), 'peserta_id' => $p->id])->tampil());
    }

    public function update(Request $request, Milestone $milestone)
    {
        $this->terjangkau($milestone->peserta)->pastikanAktif();
        $milestone->update($this->isian($request));

        return $this->data($milestone->tampil());
    }
}
