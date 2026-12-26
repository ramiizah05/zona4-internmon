<?php

namespace App\Http\Controllers\Api\Aktivitas;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\Jurnal;
use App\Models\Notifikasi;
use App\Models\Peserta;
use App\Services\Kehadiran;
use App\Services\Rekap;
use App\Support\Aturan;
use App\Support\Daftar;
use App\Support\Gagal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JurnalController extends Controller
{
    private const BISA_DIUBAH = ['draft', 'perlu_revisi'];

    public function index(Request $request)
    {
        $pid = Daftar::teks($request, 'peserta_id');
        $ids = $pid !== '' ? [$this->terjangkau($pid)->id] : Peserta::terjangkau($request->user())->pluck('id');
        $query = Jurnal::query()->whereIn('peserta_id', $ids)->with(Jurnal::RELASI);
        if ($status = Daftar::saringan($request)['status'] ?? null) {
            $query->where('status', $status);
        }
        if ($kata = Daftar::teks($request, 'q')) {
            $query->whereHas('peserta.user', fn ($u) => $u->where('nama', 'like', '%'.addcslashes($kata, '%_\\').'%'));
        }

        return response()->json(Daftar::dariQuery($request, $query, ['tanggal', 'status'], '-tanggal', fn (Jurnal $j) => $j->tampil()));
    }

    public function show(Jurnal $jurnal)
    {
        $this->terjangkau($jurnal->peserta);

        return $this->data($jurnal->tampil());
    }

    /**
     * Memeriksa baris kegiatan dan lampiran.
     * Lampiran baru harus berkas yang diunggah sendiri.
     */
    private function isian(Request $request, Peserta $p, array $lampiranLama = []): array
    {
        $data = $request->validate([
            'kegiatan' => ['nullable', 'array', 'max:30'],
            'kegiatan.*' => ['array'],
            'kegiatan.*.uraian' => ['nullable', 'string', 'max:2000'],
            'kegiatan.*.jam_mulai' => ['nullable', 'date_format:H:i'],
            'kegiatan.*.jam_selesai' => ['nullable', 'date_format:H:i'],
            'kegiatan.*.milestone_id' => ['nullable', 'integer'],
            'lampiran' => ['nullable', 'array', 'max:10'],
            'lampiran.*' => ['integer'],
        ], [
            'kegiatan.max' => 'Maksimal 30 baris kegiatan.', 'kegiatan.*.uraian.*' => 'Uraian terlalu panjang.',
            'kegiatan.*.jam_mulai.*' => 'Jam tidak valid.', 'kegiatan.*.jam_selesai.*' => 'Jam tidak valid.',
            'lampiran.max' => 'Maksimal 10 lampiran.',
        ]);
        $kegiatan = array_values($data['kegiatan'] ?? []);
        if ($e = Aturan::cekKegiatan($kegiatan)) {
            Gagal::salah($e);
        }
        $lampiran = array_values(array_unique(array_map('intval', $data['lampiran'] ?? [])));
        $baru = array_diff($lampiran, $lampiranLama);
        if ($baru && Berkas::whereIn('id', $baru)->where('pemilik_id', $request->user()->id)->count() !== count($baru)) {
            Gagal::tolak(403, 'Lampiran bukan milik Anda.');
        }
        $milestone = $p->milestone()->pluck('id')->all();

        return [
            'kegiatan' => array_map(fn ($k) => [
                'uraian' => trim($k['uraian']), 'jam_mulai' => $k['jam_mulai'], 'jam_selesai' => $k['jam_selesai'],
                'milestone_id' => in_array((int) ($k['milestone_id'] ?? 0), $milestone, true) ? (int) $k['milestone_id'] : null,
            ], $kegiatan),
            'lampiran' => $lampiran,
        ];
    }

    private function tulis(Jurnal $j, array $isi): void
    {
        $j->kegiatan()->delete();
        $j->kegiatan()->createMany($isi['kegiatan']);
        $j->lampiran()->sync($isi['lampiran']);
        $j->unsetRelations();
    }

    public function store(Request $request)
    {
        $p = $this->pesertaSaya($request)->pastikanAktif();
        $t = $p->penempatanWajib();
        $tanggal = $request->input('tanggal');
        $sah = is_string($tanggal) && validator(['t' => $tanggal], ['t' => 'date_format:Y-m-d'])->passes();
        if (! $sah || $tanggal > Aturan::hariIni()) {
            Gagal::salah(['tanggal' => 'Jurnal tidak bisa dibuat untuk tanggal mendatang.']);
        }
        if ($tanggal < $t->mulai || $tanggal > $t->selesai) {
            Gagal::salah(['tanggal' => 'Tanggal di luar masa penempatan Anda.']);
        }
        if ($p->jurnal()->where('tanggal', $tanggal)->exists()) {
            Gagal::tolak(422, 'Jurnal untuk tanggal ini sudah ada.');
        }
        $isi = $this->isian($request, $p);
        try {
            $j = DB::transaction(function () use ($p, $tanggal, $isi) {
                $j = Jurnal::create(['peserta_id' => $p->id, 'tanggal' => $tanggal, 'riwayat' => []]);
                $this->tulis($j, $isi);

                return $j;
            });
        } catch (UniqueConstraintViolationException) {
            Gagal::tolak(422, 'Jurnal untuk tanggal ini sudah ada.');
        }

        return $this->dibuat($j->refresh()->tampil());
    }

    /** Jalankan perubahan status di bawah kunci baris supaya dua permintaan tidak saling menimpa. */
    private function terkunci(Jurnal $jurnal, callable $ubah)
    {
        return DB::transaction(function () use ($jurnal, $ubah) {
            $j = Jurnal::whereKey($jurnal->id)->lockForUpdate()->firstOrFail();

            return $ubah($j);
        });
    }

    private function milikSaya(Jurnal $j): Peserta
    {
        $p = $this->terjangkau($j->peserta)->pastikanAktif();
        if (! in_array($j->status, self::BISA_DIUBAH, true)) {
            Gagal::tolak(422, $j->status === 'disetujui' ? 'Jurnal yang disetujui sudah terkunci.' : 'Jurnal sedang menunggu validasi.');
        }

        return $p;
    }

    public function update(Request $request, Jurnal $jurnal)
    {
        return $this->terkunci($jurnal, function (Jurnal $j) use ($request) {
            $p = $this->milikSaya($j);
            $this->tulis($j, $this->isian($request, $p, $j->lampiran()->pluck('files.id')->all()));

            return $this->data($j->tampil());
        });
    }

    public function lampiran(Request $request, Jurnal $jurnal)
    {
        return $this->terkunci($jurnal, function (Jurnal $j) use ($request) {
            $this->milikSaya($j);
            $id = $request->input('file_id');
            if (! is_numeric($id) || ! Berkas::whereKey((int) $id)->where('pemilik_id', $request->user()->id)->exists()) {
                Gagal::salah(['file_id' => 'Unggah berkas dulu.']);
            }
            if ($j->lampiran()->count() >= 10) {
                Gagal::tolak(422, 'Maksimal 10 lampiran.');
            }
            $j->lampiran()->syncWithoutDetaching([(int) $id]);

            return $this->dibuat($j->tampil());
        });
    }

    /** Jam kegiatan hanya sah kalau pesertanya tercatat hadir di hari kerja itu. */
    private function pastikanHadir(Peserta $p, Jurnal $j, string $saran): void
    {
        if ((new Kehadiran)->tanpaAbsensi($p, $j->tanggal)) {
            Gagal::tolak(422, 'Tidak ada absensi pada '.Rekap::tanggal($j->tanggal).". $saran");
        }
    }

    public function ajukan(Request $request, Jurnal $jurnal)
    {
        return $this->terkunci($jurnal, function (Jurnal $j) use ($request) {
            $p = $this->milikSaya($j);
            if (! $j->kegiatan()->exists()) {
                Gagal::tolak(422, 'Isi minimal satu kegiatan sebelum mengajukan.');
            }
            $this->pastikanHadir($p, $j, 'Jurnal bisa diajukan setelah absensinya tercatat.');
            $j->status = 'diajukan';
            $j->catatRiwayat('diajukan', $request->user());
            $j->save();
            $p->kabariPembimbing('Jurnal diajukan',
                "{$request->user()->nama} mengajukan jurnal {$j->tanggal}.", '/validasi');

            return $this->data($j->tampil());
        });
    }

    public function validasi(Request $request, Jurnal $jurnal)
    {
        return $this->terkunci($jurnal, function (Jurnal $j) use ($request) {
            $p = $this->terjangkau($j->peserta)->pastikanAktif();
            if ($j->status !== 'diajukan') {
                Gagal::tolak(422, 'Jurnal ini tidak sedang menunggu validasi.');
            }
            $status = $request->input('status');
            if (! in_array($status, ['disetujui', 'perlu_revisi'], true)) {
                Gagal::tolak(422, 'Keputusan tidak dikenal.');
            }
            $catatan = is_string($request->input('catatan')) ? trim($request->input('catatan')) : '';
            if ($status === 'perlu_revisi' && $catatan === '') {
                Gagal::salah(['catatan' => 'Catatan wajib diisi supaya peserta tahu apa yang diperbaiki.']);
            }
            if ($status === 'disetujui') {
                $this->pastikanHadir($p, $j, 'Catatkan dulu absensinya di detail peserta, atau minta revisi.');
            }
            $j->fill([
                'status' => $status, 'catatan_pembimbing' => $catatan, 'validator_id' => $request->user()->id,
                'divalidasi_at' => $status === 'disetujui' ? Aturan::sekarang() : null,
                'jumlah_revisi' => $j->jumlah_revisi + ($status === 'perlu_revisi' ? 1 : 0),
            ]);
            $j->catatRiwayat($status, $request->user(), $catatan);
            $j->save();
            AuditLog::catat('Memvalidasi jurnal', ['peserta_id' => $p->id], 'diajukan', $status);
            Notifikasi::kirim($p->user_id, $status === 'disetujui' ? 'Jurnal disetujui' : 'Jurnal perlu revisi',
                "Jurnal {$j->tanggal}".($catatan !== '' ? ": $catatan" : ' sudah disetujui.'), "/jurnal?tanggal={$j->tanggal}");

            return $this->data($j->tampil());
        });
    }
}
