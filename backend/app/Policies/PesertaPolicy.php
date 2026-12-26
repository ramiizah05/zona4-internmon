<?php

namespace App\Policies;

use App\Models\Peserta;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PesertaPolicy
{
    /** Admin: semua. Peserta: miliknya. Pembimbing: bimbingannya, sebagai utama atau pendamping. */
    public function lihat(User $user, Peserta $peserta): Response
    {
        $boleh = match ($user->role) {
            'admin' => true,
            'peserta' => $peserta->user_id === $user->id,
            'pembimbing' => $peserta->pembimbingAktif()->contains('id', $user->id),
            default => false,
        };

        return $boleh ? Response::allow() : Response::deny('Anda tidak berhak membuka data peserta ini.');
    }
}
