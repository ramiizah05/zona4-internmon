<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Peserta;
use App\Services\Unggahan;
use App\Support\Aturan;
use App\Support\Gagal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DokumenController extends Controller
{
    public function index(Peserta $peserta)
    {
        $this->terjangkau($peserta);

        return $this->data($peserta->dokumen()->with('file')->latest('id')->get()
            ->map(fn (Dokumen $d) => [...$d->tampil(), 'file' => $d->file->tampil()]));
    }

    public function store(Request $request, Peserta $peserta)
    {
        $this->terjangkau($peserta)->pastikanAktif();
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(Dokumen::JENIS))],
            // Hanya berkas yang diunggah sendiri.
            'file_id' => ['required', 'integer', Rule::exists('files', 'id')->where('pemilik_id', $request->user()->id)],
        ], ['jenis.*' => 'Pilih jenis dokumen.', 'file_id.*' => 'Unggah berkas dulu.']);

        $berkas = Berkas::findOrFail($data['file_id']);
        $boleh = Dokumen::JENIS[$data['jenis']];
        if (! in_array(pathinfo($berkas->path, PATHINFO_EXTENSION), $boleh, true)) {
            Gagal::salah(['file_id' => 'Untuk jenis ini berkasnya harus '.mb_strtoupper(implode(', ', array_diff($boleh, ['jpeg']))).'.']);
        }
        if (! $request->user()->adalah('peserta')) {
            $berkas->update(['nama_file' => Unggahan::gantiOrang($berkas->nama_file, $peserta->user->nama)]);
        }

        $d = Dokumen::create([...$data, 'peserta_id' => $peserta->id, 'catatan' => '', 'dibuat_at' => Aturan::sekarang()]);

        return $this->dibuat($d->refresh()->tampil());
    }

    public function keputusan(Request $request, Dokumen $dokumen)
    {
        $dokumen->peserta->pastikanAktif();
        if ($dokumen->status !== 'diunggah') {
            Gagal::tolak(422, 'Dokumen ini sudah diperiksa.');
        }
        $status = $request->input('status');
        if (! in_array($status, ['diverifikasi', 'ditolak'], true)) {
            Gagal::tolak(422, 'Keputusan tidak dikenal.');
        }
        $catatan = is_string($request->input('catatan')) ? trim($request->input('catatan')) : '';
        if ($status === 'ditolak' && $catatan === '') {
            Gagal::salah(['catatan' => 'Catatan wajib diisi.']);
        }
        AuditLog::catat('Memeriksa dokumen', ['peserta_id' => $dokumen->peserta_id], $dokumen->status, $status);
        $dokumen->update(['status' => $status, 'catatan' => $catatan]);

        return $this->data($dokumen->tampil());
    }
}
