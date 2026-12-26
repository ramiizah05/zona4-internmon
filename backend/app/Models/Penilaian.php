<?php

namespace App\Models;

use App\Support\Aturan;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penilaian extends Dasar
{
    protected $table = 'penilaian';

    protected function casts(): array
    {
        return ['nilai_akhir' => 'float'];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(Peserta::class);
    }

    public function pembimbing(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembimbing_id');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(PenilaianDetail::class)->orderByDesc('kelompok')->orderBy('kriteria_id');
    }

    /** Isi penilaian peserta. Yang final memakai salinan kriterianya sendiri; yang belum memakai kriteria yang berlaku. */
    public static function lihat(Peserta $p): array
    {
        $n = $p->penilaian()->with(['detail', 'pembimbing'])->first();
        $umum = ['status' => $n?->status, 'judul' => $n?->judul ?? '', 'catatan' => $n?->catatan ?? '', 'pembimbing' => $n?->pembimbing?->nama];
        if ($n?->status === 'difinalisasi') {
            return [
                ...$umum, 'id' => $n->id, 'peserta_id' => $n->peserta_id, 'pembimbing_id' => $n->pembimbing_id,
                'difinalisasi_at' => Aturan::iso($n->difinalisasi_at), 'nilai_akhir' => $n->nilai_akhir,
                'detail' => $n->detail->map->tampil()->all(),
            ];
        }
        $skor = $n ? $n->detail->pluck('skor', 'kriteria_id') : collect();
        $detail = KriteriaPenilaian::berlaku()->map(fn ($k) => [
            'kriteria_id' => $k->id, 'kelompok' => $k->kelompok, 'nama' => $k->nama, 'bobot' => $k->bobot, 'skor' => $skor[$k->id] ?? null,
        ])->all();

        return [...$umum, 'detail' => $detail, 'nilai_akhir' => Aturan::nilaiAkhir($detail)];
    }
}
