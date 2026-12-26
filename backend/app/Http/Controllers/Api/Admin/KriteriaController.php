<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\KriteriaPenilaian;
use App\Support\Gagal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KriteriaController extends Controller
{
    public function index()
    {
        return $this->data(KriteriaPenilaian::berlaku());
    }

    public function update(Request $request)
    {
        $kriteria = $request->input('kriteria');
        $kriteria = is_array($kriteria) ? array_values($kriteria) : [];
        $e = [];
        $total = array_fill_keys(array_keys(KriteriaPenilaian::KELOMPOK), 0);
        foreach ($kriteria as $i => $k) {
            $nama = is_string($k['nama'] ?? null) ? trim($k['nama']) : '';
            $bobot = is_numeric($k['bobot'] ?? null) ? (float) $k['bobot'] : 0;
            if ($nama === '' || mb_strlen($nama) > 150) {
                $e["$i.nama"] = 'Nama wajib diisi.';
            }
            if (! ($bobot > 0 && $bobot <= 100)) {
                $e["$i.bobot"] = 'Isi lebih dari 0.';
            }
            $kelompok = $k['kelompok'] ?? null;
            if (is_string($kelompok) && isset($total[$kelompok])) {
                $total[$kelompok] += round($bobot, 2);
            } else {
                $e["$i.kelompok"] = 'Pilih kelompok.';
            }
            $kriteria[$i] = ['id' => $k['id'] ?? null, 'kelompok' => $kelompok, 'nama' => $nama, 'bobot' => round($bobot, 2)];
        }
        // Di formulir, nilai total adalah rata-rata dua kelompok, jadi masing-masing separuhnya.
        if (collect($total)->contains(fn ($n) => abs($n - 50) > 0.001)) {
            $e['total'] = 'Jumlah bobot tiap kelompok harus tepat 50.';
        }
        if ($e) {
            Gagal::salah($e);
        }

        DB::transaction(function () use ($kriteria) {
            $ringkas = fn () => KriteriaPenilaian::berlaku()->map(fn ($k) => "{$k->nama} {$k->bobot}")->implode(', ');
            $lama = $ringkas();
            KriteriaPenilaian::query()->update(['aktif' => false]);
            foreach ($kriteria as $k) {
                $isi = ['kelompok' => $k['kelompok'], 'nama' => $k['nama'], 'bobot' => $k['bobot'], 'aktif' => true];
                $ada = is_numeric($k['id']) ? KriteriaPenilaian::find((int) $k['id']) : null;
                $ada ? $ada->update($isi) : KriteriaPenilaian::create($isi);
            }
            AuditLog::catat('Mengubah bobot penilaian', [], $lama, $ringkas());
        });

        return $this->data(KriteriaPenilaian::berlaku());
    }
}
