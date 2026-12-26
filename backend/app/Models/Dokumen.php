<?php

namespace App\Models;

use App\Support\Aturan;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dokumen extends Dasar
{
    private const UMUM = ['pdf', 'jpg', 'jpeg', 'png'];

    /** Tipe berkas yang diterima untuk tiap jenis dokumen. */
    public const JENIS = [
        'surat_pengantar' => self::UMUM, 'proposal' => self::UMUM, 'laporan_akhir' => self::UMUM,
        'presentasi' => ['ppt', 'pptx', 'pdf'], 'foto' => ['jpg', 'jpeg', 'png'], 'lainnya' => self::UMUM,
    ];

    protected $table = 'dokumen';

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(Peserta::class);
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'file_id');
    }

    public function tampil(): array
    {
        return [
            'id' => $this->id, 'peserta_id' => $this->peserta_id, 'jenis' => $this->jenis, 'file_id' => $this->file_id,
            'status' => $this->status, 'catatan' => $this->catatan ?? '', 'dibuat_at' => Aturan::iso($this->dibuat_at),
        ];
    }
}
