<?php

namespace App\Http\Controllers;

use App\Models\Peserta;
use App\Support\Gagal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

abstract class Controller
{
    protected function data(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status);
    }

    protected function dibuat(mixed $data): JsonResponse
    {
        return $this->data($data, 201);
    }

    /** Peserta yang boleh dilihat pengguna ini; selain itu 403. */
    protected function terjangkau(Peserta|int|string $peserta): Peserta
    {
        $p = $peserta instanceof Peserta ? $peserta : Peserta::findOrFail((int) $peserta);
        Gate::authorize('lihat', $p);

        return $p;
    }

    /** PDF yang langsung bisa dibuka dan dicetak browser. */
    protected function pdf(string $isi, string $nama): Response
    {
        return response($isi, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition('inline', $nama, Str::ascii($nama)),
        ]);
    }

    protected function pesertaSaya(Request $request): Peserta
    {
        return $request->user()->peserta ?? Gagal::tolak(404, 'Data peserta belum dibuat.');
    }

    /** Peserta selalu dirinya sendiri; role lain menyebut peserta_id. */
    protected function pesertaDipilih(Request $request): Peserta
    {
        if ($request->user()->adalah('peserta')) {
            return $this->pesertaSaya($request);
        }
        $id = $request->input('peserta_id');

        return $this->terjangkau(is_scalar($id) ? (int) $id : 0);
    }
}
