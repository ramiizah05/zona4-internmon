<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Notifikasi;
use App\Models\Penempatan;
use App\Models\Peserta;
use App\Models\User;
use App\Services\Aktivitas;
use App\Services\Akun;
use App\Services\Kehadiran;
use App\Services\Kelengkapan;
use App\Services\PaketPeserta;
use App\Services\Rekap;
use App\Support\Daftar;
use App\Support\Gagal;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PesertaController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $ringkasan = ! $user->adalah('admin');
        $relasi = $ringkasan ? [...Peserta::RELASI, 'absensi', 'izin', 'jurnal.kegiatan'] : Peserta::RELASI;
        $kehadiran = new Kehadiran;

        $baris = Peserta::terjangkau($user)->with($relasi)->orderBy('id')->get()->map(function (Peserta $p) use ($ringkasan, $kehadiran) {
            $v = $p->tampil();
            $v['unit_kerja_id'] = $v['penempatan']['unit_kerja_id'] ?? 'belum';
            if ($ringkasan) {
                $v['menit'] = Kehadiran::menitDisetujui($p);
                $v['kehadiran'] = Kehadiran::hitung($kehadiran->harian($p));
                $v['menunggu'] = $p->jurnal->where('status', 'diajukan')->count();
            }

            return $v;
        })->all();

        return response()->json(Daftar::dariArray($request, $baris, ['nama', 'nim', 'universitas', 'prodi', 'pembimbing']));
    }

    public function show(Request $request, Peserta $peserta)
    {
        $this->terjangkau($peserta);
        $admin = $request->user()->adalah('admin');
        $v = $peserta->tampil();
        $v['riwayat_penempatan'] = $peserta->penempatan()->with(['unitKerja', 'pembimbing', 'pendamping'])->latest('id')->get()->map->tampil();
        if ($admin) {
            $v['kelengkapan'] = Kelengkapan::untuk($peserta);
            $v['audit'] = AuditLog::where('peserta_id', $peserta->id)->orWhere('objek_user_id', $peserta->user_id)
                ->latest('id')->limit(200)->get()->map->tampil();
        }

        return $this->data($v);
    }

    public function store(Request $request)
    {
        return $this->dibuat(Akun::buat($request, 'peserta'));
    }

    public function update(Request $request, Peserta $peserta)
    {
        if ($peserta->status === 'diarsipkan') {
            Gagal::tolak(422, 'Data yang diarsipkan tidak bisa diubah.');
        }
        $input = $request->all();
        if (is_string($input['email'] ?? null)) {
            $input['email'] = User::normalEmail($input['email']);
        }
        $data = validator($input, [...Akun::aturanUser($peserta->user_id), ...Akun::aturanPeserta($peserta->id)], Akun::PESAN)->validate();

        DB::transaction(function () use ($peserta, $data) {
            $peserta->update(collect($data)->only(['nim', 'prodi_id', 'periode_id', 'jenis'])->all());
            $peserta->user->update(collect($data)->only(['nama', 'email'])->all());
        });

        return $this->data($peserta->fresh()->tampil());
    }

    public function penempatan(Request $request, Peserta $peserta)
    {
        $peserta->pastikanAktif();
        $pembimbing = Rule::exists('users', 'id')->where('role', 'pembimbing')->where('aktif', true);
        $data = $request->validate([
            'unit_kerja_id' => ['required', 'integer', 'exists:unit_kerja,id'],
            'pembimbing_id' => ['required', 'integer', (clone $pembimbing)->where('unit_kerja_id', (int) $request->input('unit_kerja_id'))],
            'pendamping_ids' => ['nullable', 'array', 'max:5'],
            'pendamping_ids.*' => ['integer', 'distinct', 'different:pembimbing_id', $pembimbing],
            'mulai' => ['required', 'date_format:Y-m-d'],
            'selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:mulai'],
        ], [
            'unit_kerja_id.*' => 'Pilih lokasi penugasan.',
            'pembimbing_id.*' => 'Pilih pembimbing yang bertugas di lokasi ini.',
            'pendamping_ids.max' => 'Pendamping maksimal lima orang.',
            'pendamping_ids.*.different' => 'Pendamping harus berbeda dari pembimbing utama.',
            'pendamping_ids.*' => 'Pilih pembimbing yang aktif.',
            'mulai.*' => 'Tanggal mulai wajib diisi.',
            'selesai.after_or_equal' => 'Tanggal selesai harus setelah tanggal mulai.',
            'selesai.*' => 'Tanggal selesai wajib diisi.',
        ]);
        $this->pastikanMasaMencakup($peserta, $data);

        DB::transaction(function () use ($peserta, $data) {
            Peserta::whereKey($peserta->id)->lockForUpdate()->first();
            $lama = $peserta->penempatan()->where('aktif', true)->with(['unitKerja', 'pembimbing', 'pendamping'])->first();
            $lama?->update(['aktif' => false]);
            $baru = Penempatan::create([...Arr::except($data, 'pendamping_ids'), 'peserta_id' => $peserta->id, 'aktif' => true]);
            $baru->pendamping()->sync($data['pendamping_ids'] ?? []);
            $baru->load(['unitKerja', 'pembimbing', 'pendamping']);
            $semua = fn (?Penempatan $t) => collect($t ? [$t->pembimbing, ...$t->pendamping] : []);
            $label = fn (?Penempatan $t) => $t ? "{$t->unitKerja->nama} / ".$semua($t)->pluck('nama')->implode(', ') : null;
            AuditLog::catat('Mengubah penempatan', ['peserta_id' => $peserta->id], $label($lama), $label($baru));
            foreach ($semua($baru)->pluck('id')->diff($semua($lama)->pluck('id')) as $id) {
                Notifikasi::kirim($id, 'Peserta baru ditempatkan',
                    "{$peserta->user->nama} ditempatkan di {$baru->unitKerja->nama}.", "/bimbingan/{$peserta->id}");
            }
        });

        return $this->data($peserta->fresh()->tampil());
    }

    /**
     * Absensi dan jurnal di luar masa magang tidak terhitung, jadi rentangnya tidak boleh memotongnya.
     * Berlaku juga saat pindah lokasi: penempatan baru tetap memakai awal masa magang.
     */
    private function pastikanMasaMencakup(Peserta $peserta, array $data): void
    {
        $tanggal = $peserta->absensi()->pluck('tanggal')->merge($peserta->jurnal()->pluck('tanggal'));
        if ($tanggal->isEmpty()) {
            return;
        }
        if ($data['mulai'] > $tanggal->min()) {
            Gagal::salah(['mulai' => 'Sudah ada absensi atau jurnal sejak '.Rekap::tanggal($tanggal->min()).'.']);
        }
        if ($data['selesai'] < $tanggal->max()) {
            Gagal::salah(['selesai' => 'Sudah ada absensi atau jurnal sampai '.Rekap::tanggal($tanggal->max()).'.']);
        }
    }

    /** Masa magang bisa diubah admin dan pembimbingnya, tidak oleh peserta. */
    public function masa(Request $request, Peserta $peserta)
    {
        $this->terjangkau($peserta)->pastikanAktif();
        $data = $request->validate([
            'mulai' => ['required', 'date_format:Y-m-d'],
            'selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:mulai'],
        ], [
            'mulai.*' => 'Tanggal mulai wajib diisi.',
            'selesai.after_or_equal' => 'Tanggal selesai harus setelah tanggal mulai.', 'selesai.*' => 'Tanggal selesai wajib diisi.',
        ]);
        $t = $peserta->penempatanAktif ?? Gagal::tolak(422, 'Peserta ini belum punya lokasi penugasan.');
        $this->pastikanMasaMencakup($peserta, $data);

        DB::transaction(function () use ($peserta, $t, $data) {
            $rentang = fn (string $a, string $b) => Rekap::tanggal($a).' s.d. '.Rekap::tanggal($b);
            [$lama, $baru] = [$rentang($t->mulai, $t->selesai), $rentang($data['mulai'], $data['selesai'])];
            if ($lama === $baru) {
                return;
            }
            $t->update($data);
            AuditLog::catat('Mengubah masa magang', ['peserta_id' => $peserta->id], $lama, $baru);
            Notifikasi::kirim($peserta->user_id, 'Masa magang diubah', "Masa magang Anda sekarang $baru.", '/profil');
        });

        return $this->data($peserta->fresh()->tampil());
    }

    /** Riwayat aktivitas untuk pembimbing. */
    public function aktivitas(Request $request, Peserta $peserta)
    {
        $this->terjangkau($peserta);

        return response()->json(Daftar::dariArray($request, Aktivitas::untuk($peserta), ['teks', 'ket']));
    }

    /** Laporan, foto, PPT, dan nilai dalam satu .zip setelah programnya selesai. */
    public function paket(Peserta $peserta)
    {
        $this->terjangkau($peserta);
        if ($peserta->status === 'aktif') {
            Gagal::tolak(422, 'Paket berkas tersedia setelah programnya selesai.');
        }
        $nama = 'Berkas magang '.PaketPeserta::namaAman($peserta).'.zip';

        return response()->download(PaketPeserta::buat($peserta), $nama, ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    public function tutup(Peserta $peserta)
    {
        $peserta->pastikanAktif();
        if (! Kelengkapan::lengkap($peserta)) {
            Gagal::tolak(422, 'Program belum bisa ditutup karena syaratnya belum lengkap.');
        }
        $peserta->update(['status' => 'selesai', 'selesai_pada' => now()]);
        AuditLog::catat('Mengubah status peserta', ['peserta_id' => $peserta->id], 'aktif', 'selesai');

        return $this->data($peserta->fresh()->tampil());
    }

    public function arsip(Peserta $peserta)
    {
        if ($peserta->status !== 'selesai') {
            Gagal::tolak(422, 'Hanya peserta yang programnya selesai yang bisa diarsipkan.');
        }
        $peserta->update(['status' => 'diarsipkan']);
        AuditLog::catat('Mengubah status peserta', ['peserta_id' => $peserta->id], 'selesai', 'diarsipkan');

        return $this->data($peserta->fresh()->tampil());
    }
}
