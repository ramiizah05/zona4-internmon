<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\HariLibur;
use App\Models\Penempatan;
use App\Models\Periode;
use App\Models\Peserta;
use App\Models\ProgramStudi;
use App\Models\UnitKerja;
use App\Models\Universitas;
use App\Models\User;
use App\Support\Aturan;
use App\Support\Daftar;
use App\Support\Gagal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Master data: universitas, prodi, unit kerja (lokasi penugasan), periode, hari libur. */
class MasterController extends Controller
{
    private const MODEL = [
        'universitas' => Universitas::class,
        'prodi' => ProgramStudi::class,
        'unit-kerja' => UnitKerja::class,
        'periode' => Periode::class,
        'hari-libur' => HariLibur::class,
    ];

    private function jenis(Request $request): string
    {
        return $request->route()->defaults['jenis'];
    }

    public function index(Request $request)
    {
        $jenis = $this->jenis($request);
        $query = self::MODEL[$jenis]::query()->orderBy('id');
        if ($jenis === 'prodi') {
            $query->with('universitas');
        }
        $jumlah = $jenis === 'periode' ? Peserta::selectRaw('periode_id, count(*) as n')->groupBy('periode_id')->pluck('n', 'periode_id') : null;
        $pembimbing = $jenis === 'unit-kerja' ? User::where('role', 'pembimbing')->where('aktif', true)->orderBy('nama')->get()->groupBy('unit_kerja_id') : null;
        $baris = $query->get()->map(function ($x) use ($jenis, $jumlah, $pembimbing) {
            $v = $x->attributesToArray();
            if ($jenis === 'periode') {
                $v['status'] = Aturan::statusPeriode($x->tanggal_mulai, $x->tanggal_selesai);
                $v['jumlah_peserta'] = (int) ($jumlah[$x->id] ?? 0);
            }
            if ($jenis === 'unit-kerja') {
                $v['pembimbing'] = $pembimbing->get($x->id)?->pluck('nama')->all() ?? [];
            }
            if ($jenis === 'prodi') {
                $v['universitas'] = $x->universitas?->nama;
            }

            return $v;
        })->all();

        return response()->json(Daftar::dariArray($request, $baris, ['nama', 'kode', 'wilayah', 'universitas']));
    }

    private function isian(Request $request, ?int $id = null): array
    {
        $jenis = $this->jenis($request);
        $teks = fn (int $maks) => ['required', 'string', "max:$maks"];
        $unik = fn (string $tabel, string $kolom) => Rule::unique($tabel, $kolom)->ignore($id);

        $aturan = match ($jenis) {
            'universitas' => ['nama' => [...$teks(150), $unik('universitas', 'nama')]],
            'prodi' => [
                'universitas_id' => ['required', 'integer', 'exists:universitas,id'],
                'nama' => [...$teks(150), $unik('program_studi', 'nama')->where('universitas_id', (int) $request->input('universitas_id'))],
            ],
            'unit-kerja' => [
                'nama' => [...$teks(150), $unik('unit_kerja', 'nama')],
                'wilayah' => ['nullable', 'string', 'max:100'],
                'kode' => ['nullable', 'string', 'max:20', $unik('unit_kerja', 'kode')],
                'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            ],
            'periode' => [
                'nama' => [...$teks(150), $unik('periode', 'nama')],
                'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
                'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after:tanggal_mulai'],
            ],
            'hari-libur' => ['nama' => $teks(150), 'tanggal' => ['required', 'date_format:Y-m-d', $unik('hari_libur', 'tanggal')]],
        };
        $label = [
            'universitas' => ['nama' => 'Nama universitas'],
            'prodi' => ['nama' => 'Nama program studi', 'universitas_id' => 'Universitas'],
            'unit-kerja' => ['nama' => 'Nama lokasi', 'wilayah' => 'Area', 'kode' => 'Kode', 'latitude' => 'Latitude', 'longitude' => 'Longitude'],
            'periode' => ['nama' => 'Nama periode', 'tanggal_mulai' => 'Tanggal mulai', 'tanggal_selesai' => 'Tanggal selesai'],
            'hari-libur' => ['nama' => 'Nama hari libur', 'tanggal' => 'Tanggal'],
        ][$jenis];
        $pesan = [];
        foreach ($label as $k => $l) {
            $pesan["$k.required"] = "$l wajib diisi.";
            $pesan["$k.required_with"] = "$l wajib diisi.";
            $pesan["$k.unique"] = "$l sudah ada.";
            $pesan["$k.*"] = "$l tidak valid.";
        }
        $pesan['tanggal_selesai.after'] = 'Tanggal selesai harus setelah tanggal mulai.';

        return $request->validate($aturan, $pesan);
    }

    public function store(Request $request)
    {
        return $this->dibuat(self::MODEL[$this->jenis($request)]::create($this->isian($request)));
    }

    public function update(Request $request, int $id)
    {
        $x = self::MODEL[$this->jenis($request)]::findOrFail($id);
        $x->update($this->isian($request, $x->id));

        return $this->data($x);
    }

    public function destroy(Request $request, int $id)
    {
        $jenis = $this->jenis($request);
        $x = self::MODEL[$jenis]::findOrFail($id);
        $dipakai = match ($jenis) {
            'universitas' => ProgramStudi::where('universitas_id', $x->id)->exists(),
            'prodi' => Peserta::where('prodi_id', $x->id)->exists(),
            'unit-kerja' => Penempatan::where('unit_kerja_id', $x->id)->exists() || User::where('unit_kerja_id', $x->id)->exists(),
            'periode' => Peserta::where('periode_id', $x->id)->exists(),
            'hari-libur' => false,
        };
        if ($dipakai) {
            Gagal::tolak(422, "{$x->nama} masih dipakai data lain, jadi tidak bisa dihapus.");
        }
        $x->delete();

        return $this->data(null);
    }
}
