<?php

namespace App\Policies;

use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Jurnal;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BerkasPolicy
{
    public function __construct(private PesertaPolicy $peserta) {}

    /** Lampiran jurnal tidak terbuka bagi admin. */
    public function lihat(User $user, Berkas $berkas): Response
    {
        if ($berkas->pemilik_id === $user->id) {
            return Response::allow();
        }
        $lewatDokumen = Dokumen::where('file_id', $berkas->id)->get()
            ->contains(fn (Dokumen $d) => $this->peserta->lihat($user, $d->peserta)->allowed());
        $lewatJurnal = ! $user->adalah('admin') && Jurnal::whereHas('lampiran', fn ($q) => $q->where('files.id', $berkas->id))->get()
            ->contains(fn (Jurnal $j) => $this->peserta->lihat($user, $j->peserta)->allowed());

        return $lewatDokumen || $lewatJurnal ? Response::allow() : Response::deny('Anda tidak berhak membuka berkas ini.');
    }
}
