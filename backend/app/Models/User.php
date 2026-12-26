<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    public const ROLE = ['admin', 'pembimbing', 'peserta'];

    protected $guarded = [];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'wajib_ganti_password' => 'boolean', 'password' => 'hashed'];
    }

    public function peserta(): HasOne
    {
        return $this->hasOne(Peserta::class);
    }

    /** Lokasi penugasan; hanya diisi untuk pembimbing. */
    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function foto(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'foto_id');
    }

    /** Alamat foto profil; berubah tiap kali fotonya diganti. */
    public function alamatFoto(): ?string
    {
        return $this->foto_id ? "/api/v1/users/{$this->id}/foto?v={$this->foto_id}" : null;
    }

    public function adalah(string ...$role): bool
    {
        return in_array($this->role, $role, true);
    }

    public static function sandiSementara(): string
    {
        // Tanpa karakter yang mirip (i, l, o, 0, 1) supaya mudah disalin.
        $huruf = 'abcdefghjkmnpqrstuvwxyz23456789';

        return implode('', array_map(fn () => $huruf[random_int(0, strlen($huruf) - 1)], range(1, 10)));
    }

    public static function normalEmail(string $email): string
    {
        return Str::lower(trim($email));
    }

    public function tampil(): array
    {
        return [
            'id' => $this->id, 'nama' => $this->nama, 'email' => $this->email, 'role' => $this->role,
            'aktif' => $this->aktif, 'wajib_ganti_password' => $this->wajib_ganti_password,
            'telepon' => $this->telepon ?? '', 'peserta_id' => $this->peserta?->id,
            'unit_kerja_id' => $this->unit_kerja_id, 'unit_kerja' => $this->unitKerja?->nama,
            'foto' => $this->alamatFoto(),
        ];
    }
}
