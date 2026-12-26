<?php

namespace App\Http\Controllers\Api\Evaluasi;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\KriteriaPenilaian;
use App\Models\Notifikasi;
use App\Models\Penilaian;
use App\Models\Peserta;
use App\Models\User;
use App\Services\Cetak;
use App\Support\Aturan;
use App\Support\Gagal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenilaianController extends Controller
{
    private function lihat(Peserta $p, User $user): array
    {
        $n = Penilaian::lihat($p);
        if ($user->adalah('peserta') && $n['status'] !== 'difinalisasi') {
            return ['status' => null, 'detail' => [], 'nilai_akhir' => null];
        }

        return $n;
    }

    /** Nilai diberikan oleh satu pembimbing saja; pendamping hanya melihat. */
    private function pastikanPenilai(Peserta $p, User $user): Peserta
    {
        $this->terjangkau($p)->pastikanAktif();
        if ($p->penilai()?->id !== $user->id) {
            Gagal::tolak(403, "Nilai hanya diberikan oleh {$p->penilai()?->nama} sebagai pembimbing utama.");
        }

        return $p;
    }

    /** Menyimpan skor sebagai draft. Dipanggil di dalam transaksi. */
    private function simpan(Peserta $p, Request $request): Penilaian
    {
        $isi = $request->validate(
            ['judul' => ['nullable', 'string', 'max:255'], 'catatan' => ['nullable', 'string', 'max:300']],
            ['judul.*' => 'Judul maksimal 255 karakter.', 'catatan.*' => 'Catatan maksimal 300 karakter.'],
        );
        Peserta::whereKey($p->id)->lockForUpdate()->first();
        $n = $p->penilaian()->first();
        if ($n?->status === 'difinalisasi') {
            Gagal::tolak(422, 'Nilai sudah difinalisasi dan terkunci.');
        }
        $skor = is_array($request->input('skor')) ? $request->input('skor') : [];
        $maks = config('internmon.nilai_maksimal');
        $e = [];
        $detail = KriteriaPenilaian::berlaku()->map(function ($k) use ($skor, $maks, &$e) {
            $v = $skor[$k->id] ?? null;
            $kosong = $v === null || $v === '';
            if (! $kosong && ! (is_numeric($v) && $v >= 0 && $v <= $maks)) {
                $e[$k->id] = "Isi angka 0–$maks.";
                $kosong = true;
            }

            return ['kriteria_id' => $k->id, 'kelompok' => $k->kelompok, 'nama' => $k->nama, 'bobot' => $k->bobot, 'skor' => $kosong ? null : round((float) $v, 2)];
        })->all();
        if ($e) {
            Gagal::salah($e);
        }
        $n ??= new Penilaian(['peserta_id' => $p->id, 'status' => 'draft']);
        $n->fill([...$isi, 'pembimbing_id' => $request->user()->id, 'nilai_akhir' => Aturan::nilaiAkhir($detail)])->save();
        $n->detail()->delete();
        $n->detail()->createMany($detail);

        return $n->load('detail');
    }

    public function show(Request $request, Peserta $peserta)
    {
        $this->terjangkau($peserta);

        return $this->data($this->lihat($peserta, $request->user()));
    }

    /** Formulir penilaian siap cetak. */
    public function cetak(Request $request, Peserta $peserta)
    {
        $this->terjangkau($peserta);
        if ($request->user()->adalah('peserta') && $peserta->penilaian?->status !== 'difinalisasi') {
            Gagal::tolak(422, 'Nilai belum difinalisasi.');
        }

        return $this->pdf(Cetak::penilaian($peserta), "Formulir penilaian {$peserta->user->nama}.pdf");
    }

    public function update(Request $request, Peserta $peserta)
    {
        $this->pastikanPenilai($peserta, $request->user());
        DB::transaction(fn () => $this->simpan($peserta, $request));

        return $this->data($this->lihat($peserta, $request->user()));
    }

    public function finalisasi(Request $request, Peserta $peserta)
    {
        $this->pastikanPenilai($peserta, $request->user());
        DB::transaction(function () use ($request, $peserta) {
            $n = $this->simpan($peserta, $request);
            $e = $n->detail->whereNull('skor')->mapWithKeys(fn ($d) => [$d->kriteria_id => 'Skor wajib diisi.'])->all();
            if (trim((string) $n->judul) === '') {
                $e['judul'] = 'Judul KP/TA wajib diisi.';
            }
            if ($e) {
                Gagal::salah($e);
            }
            $n->update(['status' => 'difinalisasi', 'difinalisasi_at' => Aturan::sekarang()]);
            AuditLog::catat('Memfinalisasi nilai', ['peserta_id' => $peserta->id], 'draft', "difinalisasi ({$n->nilai_akhir})");
            Notifikasi::kirim($peserta->user_id, 'Penilaian difinalisasi', 'Nilai akhir Anda sudah bisa dilihat.', '/dokumen');
        });

        return $this->data($this->lihat($peserta, $request->user()));
    }

    /** Hanya admin yang boleh membuka kunci nilai, dan selalu tercatat. */
    public function buka(Request $request, Peserta $peserta)
    {
        $peserta->pastikanAktif();
        $n = $peserta->penilaian()->first();
        if ($n?->status !== 'difinalisasi') {
            Gagal::tolak(422, 'Nilai belum difinalisasi.');
        }
        $alasan = is_string($request->input('catatan')) ? trim($request->input('catatan')) : '';
        if ($alasan === '') {
            Gagal::salah(['catatan' => 'Alasan wajib diisi.']);
        }
        DB::transaction(function () use ($n, $peserta, $alasan) {
            $n->update(['status' => 'draft', 'difinalisasi_at' => null]);
            AuditLog::catat('Membuka kunci nilai', ['peserta_id' => $peserta->id], "difinalisasi ({$n->nilai_akhir})", "draft: $alasan");
        });

        return $this->data($this->lihat($peserta, $request->user()));
    }
}
