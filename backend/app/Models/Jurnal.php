<?php

namespace App\Models;

use App\Support\Aturan;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jurnal extends Dasar
{
    protected $table = 'jurnal';

    public const RELASI = ['peserta.user', 'kegiatan.milestone', 'lampiran'];

    protected function casts(): array
    {
        return ['riwayat' => 'array'];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(Peserta::class);
    }

    public function kegiatan(): HasMany
    {
        return $this->hasMany(Kegiatan::class)->orderBy('jam_mulai')->orderBy('id');
    }

    public function lampiran(): BelongsToMany
    {
        return $this->belongsToMany(Berkas::class, 'lampiran', 'jurnal_id', 'file_id');
    }

    public function menit(): int
    {
        return Aturan::totalMenit($this->kegiatan);
    }

    public function catatRiwayat(string $status, User $oleh, string $catatan = ''): void
    {
        $this->riwayat = [...($this->riwayat ?? []), [
            'status' => $status, 'at' => Aturan::iso(Aturan::sekarang()), 'oleh' => $oleh->nama, 'catatan' => $catatan,
        ]];
    }

    public function tampil(): array
    {
        $this->loadMissing(self::RELASI);

        return [
            'id' => $this->id, 'peserta_id' => $this->peserta_id, 'tanggal' => $this->tanggal, 'status' => $this->status,
            'catatan_pembimbing' => $this->catatan_pembimbing ?? '', 'validator_id' => $this->validator_id,
            'divalidasi_at' => Aturan::iso($this->divalidasi_at), 'jumlah_revisi' => $this->jumlah_revisi,
            'riwayat' => $this->riwayat ?? [],
            'peserta' => $this->peserta->user->nama, 'foto' => $this->peserta->user->alamatFoto(),
            'menit' => $this->menit(),
            'lampiran' => $this->lampiran->map->tampil()->values()->all(),
            'kegiatan' => $this->kegiatan->map->tampil()->values()->all(),
        ];
    }
}
