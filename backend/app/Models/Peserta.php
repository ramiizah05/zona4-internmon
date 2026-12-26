<?php

namespace App\Models;

use App\Support\Gagal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class Peserta extends Dasar
{
    protected $table = 'peserta';

    public const RELASI = [
        'user', 'prodi.universitas', 'periode', 'milestone', 'penilaian',
        'penempatanAktif.unitKerja', 'penempatanAktif.pembimbing', 'penempatanAktif.pendamping',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class, 'prodi_id');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function penempatan(): HasMany
    {
        return $this->hasMany(Penempatan::class);
    }

    public function penempatanAktif(): HasOne
    {
        return $this->hasOne(Penempatan::class)->where('aktif', true);
    }

    public function milestone(): HasMany
    {
        return $this->hasMany(Milestone::class);
    }

    public function jurnal(): HasMany
    {
        return $this->hasMany(Jurnal::class);
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    public function izin(): HasMany
    {
        return $this->hasMany(Izin::class);
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(Dokumen::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }

    public function penilaian(): HasOne
    {
        return $this->hasOne(Penilaian::class);
    }

    /** Peserta yang boleh dilihat oleh pengguna ini. */
    public function scopeTerjangkau(Builder $query, User $user): void
    {
        if ($user->adalah('admin')) {
            return;
        }
        if ($user->adalah('peserta')) {
            $query->where('user_id', $user->id);

            return;
        }
        // Pembimbing: sebagai pembimbing utama atau pendamping.
        $query->whereHas('penempatanAktif', fn (Builder $t) => $t->where(fn (Builder $w) => $w
            ->where('pembimbing_id', $user->id)
            ->orWhereHas('pendamping', fn (Builder $u) => $u->whereKey($user->id))));
    }

    /** @return Collection<int, User> pembimbing utama dan pendamping yang akunnya aktif */
    public function pembimbingAktif(): Collection
    {
        $t = $this->penempatanAktif;

        return $t ? collect([$t->pembimbing, ...$t->pendamping])->filter(fn (?User $u) => $u?->aktif)->values() : collect();
    }

    /** Hanya satu pembimbing yang menilai: yang utama, atau pendamping pertama saat akun yang utama nonaktif. */
    public function penilai(): ?User
    {
        return $this->pembimbingAktif()->first();
    }

    public function kabariPembimbing(string $judul, string $isi, string $tautan): void
    {
        foreach ($this->pembimbingAktif() as $u) {
            Notifikasi::kirim($u->id, $judul, $isi, $tautan);
        }
    }

    public function pastikanAktif(): static
    {
        if ($this->status !== 'aktif') {
            Gagal::tolak(422, 'Program peserta sudah selesai, datanya hanya bisa dibaca.');
        }

        return $this;
    }

    public function penempatanWajib(): Penempatan
    {
        return $this->penempatanAktif ?? Gagal::tolak(422, 'Anda belum punya lokasi penugasan. Hubungi Admin.');
    }

    public function tampil(): array
    {
        $this->loadMissing(self::RELASI);
        $t = $this->penempatanAktif;
        $pembimbing = $this->pembimbingAktif();

        return [
            'id' => $this->id, 'user_id' => $this->user_id, 'nim' => $this->nim, 'prodi_id' => $this->prodi_id,
            'periode_id' => $this->periode_id, 'jenis' => $this->jenis, 'status' => $this->status,
            'nama' => $this->user->nama, 'email' => $this->user->email, 'telepon' => $this->user->telepon,
            'akun_aktif' => $this->user->aktif, 'foto' => $this->user->alamatFoto(),
            'prodi' => $this->prodi?->nama, 'universitas_id' => $this->prodi?->universitas_id,
            'universitas' => $this->prodi?->universitas?->nama,
            'periode' => $this->periode?->nama, 'periode_selesai' => $this->periode?->tanggal_selesai,
            'penempatan' => $t?->tampil(),
            'unit_kerja' => $t?->unitKerja?->nama,
            'pembimbing' => $pembimbing->isEmpty() ? $t?->pembimbing?->nama : $pembimbing->pluck('nama')->implode(', '),
            'penilai_id' => $this->penilai()?->id, 'penilai' => $this->penilai()?->nama,
            'progress' => $this->milestone->isEmpty() ? 0 : (int) round($this->milestone->avg('progress')),
            'status_penilaian' => $this->penilaian?->status,
        ];
    }
}
