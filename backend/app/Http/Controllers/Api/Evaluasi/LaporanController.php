<?php

namespace App\Http\Controllers\Api\Evaluasi;

use App\Http\Controllers\Controller;
use App\Jobs\BuatEkspor;
use App\Models\Ekspor;
use App\Services\PembuatLaporan;
use App\Services\Rekap;
use App\Support\Aturan;
use App\Support\Gagal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LaporanController extends Controller
{
    private const MIME = [
        'pdf' => 'application/pdf',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    private function filter(Request $request, bool $tanggalWajib = false): array
    {
        $wajib = $tanggalWajib ? 'required' : 'nullable';

        return $request->validate([
            'jenis' => ['nullable', Rule::in(array_keys(Rekap::JENIS))],
            'periode_id' => ['nullable', 'integer'],
            'unit_kerja_id' => ['nullable', 'integer'],
            'dari' => [$wajib, 'date_format:Y-m-d'],
            'sampai' => [$wajib, 'date_format:Y-m-d', ...($request->filled('dari') ? ['after_or_equal:dari'] : [])],
        ], [
            'jenis.*' => 'Jenis laporan tidak dikenal.', 'periode_id.*' => 'Periode tidak valid.', 'unit_kerja_id.*' => 'Lokasi penugasan tidak valid.',
            'dari.*' => 'Tanggal awal wajib diisi.', 'sampai.after_or_equal' => 'Tidak boleh sebelum tanggal awal.',
            'sampai.*' => 'Tanggal akhir wajib diisi.',
        ]) + ['jenis' => 'peserta'];
    }

    public function rekap(Request $request)
    {
        return $this->data(Rekap::data($request->user(), $this->filter($request)));
    }

    public function export(Request $request)
    {
        $f = $this->filter($request, true);
        $f['jenis'] ??= 'peserta';
        $format = $request->query('format');
        if (! is_string($format) || ! isset(self::MIME[$format])) {
            Gagal::salah(['format' => 'Format harus pdf atau xlsx.']);
        }
        $nama = Rekap::namaBerkas($f['jenis'], $f['dari'], $f['sampai'], $format);
        $tabel = Rekap::tabel($f['jenis'], Rekap::data($request->user(), $f));

        if (count($tabel['baris']) > config('internmon.batas_antrean')) {
            $e = Ekspor::create(['user_id' => $request->user()->id, 'nama_file' => $nama, 'dibuat_at' => Aturan::sekarang()]);
            BuatEkspor::dispatch($e->id, $f, $format);

            return $this->data(['id' => $e->id, 'status' => 'diproses', 'nama_file' => $nama], 202);
        }
        $isi = PembuatLaporan::buat($format, $f['jenis'], $tabel, $f['dari'], $f['sampai']);

        return response()->streamDownload(function () use ($isi) {
            echo $isi;
        }, $nama, ['Content-Type' => self::MIME[$format]]);
    }

    private function milik(Request $request, Ekspor $ekspor): Ekspor
    {
        if ($ekspor->user_id !== $request->user()->id) {
            Gagal::tolak(403, 'Anda tidak berhak membuka berkas ini.');
        }

        return $ekspor;
    }

    public function status(Request $request, Ekspor $ekspor)
    {
        $e = $this->milik($request, $ekspor);

        return $this->data(['id' => $e->id, 'status' => $e->status, 'nama_file' => $e->nama_file]);
    }

    public function unduh(Request $request, Ekspor $ekspor)
    {
        $e = $this->milik($request, $ekspor);
        if ($e->status !== 'selesai' || ! Storage::disk('local')->exists($e->path)) {
            Gagal::tolak(404, 'Berkas belum siap.');
        }

        return Storage::disk('local')->download($e->path, $e->nama_file);
    }
}
