<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Peserta;
use App\Support\Aturan;

/** Riwayat aktivitas satu peserta dari semua modul, terbaru di atas. */
class Aktivitas
{
    private const JURNAL = [
        'diajukan' => 'mengajukan jurnal', 'perlu_revisi' => 'meminta revisi jurnal', 'disetujui' => 'menyetujui jurnal',
    ];

    private const DOKUMEN = [
        'surat_pengantar' => 'surat pengantar', 'proposal' => 'proposal', 'laporan_akhir' => 'laporan akhir',
        'presentasi' => 'presentasi (PPT)', 'foto' => 'foto kegiatan', 'lainnya' => 'dokumen lain',
    ];

    /** @return list<array{id: string, jenis: string, at: string, teks: string, ket: string}> */
    public static function untuk(Peserta $p): array
    {
        $p->loadMissing(['user', 'absensi', 'jurnal', 'izin.pemutus', 'dokumen.file', 'feedback.penulis', 'penilaian.pembimbing']);
        $nama = $p->user->nama;
        $hasil = [];
        $catat = function (string $jenis, ?string $at, string $teks, ?string $ket = '') use (&$hasil) {
            if ($at) {
                $hasil[] = ['id' => $jenis.count($hasil), 'jenis' => $jenis, 'at' => Aturan::iso($at), 'teks' => $teks, 'ket' => $ket ?? ''];
            }
        };

        foreach ($p->absensi as $a) {
            $catat('absensi', "{$a->tanggal} {$a->check_in}", "$nama check-in", $a->status === 'terlambat' ? 'Terlambat' : '');
            $catat('absensi', $a->check_out ? "{$a->tanggal} {$a->check_out}" : null, "$nama check-out");
        }
        foreach (AuditLog::where('peserta_id', $p->id)->where('aksi', 'Mencatatkan absensi')->get() as $l) {
            $catat('absensi', $l->at, "{$l->nama} mencatatkan absensi $nama", $l->baru);
        }
        foreach ($p->jurnal as $j) {
            foreach ($j->riwayat ?? [] as $r) {
                $oleh = $r['status'] === 'diajukan' ? $nama : $r['oleh'];
                $catat('jurnal', $r['at'], "$oleh ".self::JURNAL[$r['status']].' '.Rekap::tanggal($j->tanggal), $r['catatan'] ?? '');
            }
        }
        foreach ($p->izin as $i) {
            $rentang = Rekap::tanggal($i->mulai).($i->selesai !== $i->mulai ? ' s.d. '.Rekap::tanggal($i->selesai) : '');
            $putusan = $i->status === 'diajukan' ? 'Menunggu keputusan' : ucfirst($i->status).($i->pemutus ? " oleh {$i->pemutus->nama}" : '');
            $catat('izin', $i->dibuat_at, "$nama mengajukan {$i->jenis} untuk $rentang", "{$i->alasan} ($putusan)");
        }
        foreach ($p->dokumen as $d) {
            $catat('dokumen', $d->dibuat_at, 'Dokumen '.self::DOKUMEN[$d->jenis].' diunggah', $d->file->nama_file);
        }
        foreach ($p->feedback as $f) {
            $catat('feedback', $f->dibuat_at, "{$f->penulis?->nama} memberi feedback", $f->isi);
        }
        if ($p->penilaian?->status === 'difinalisasi') {
            $catat('penilaian', $p->penilaian->difinalisasi_at, "{$p->penilaian->pembimbing?->nama} memfinalisasi nilai", 'Nilai akhir '.Cetak::angka($p->penilaian->nilai_akhir));
        }
        usort($hasil, fn ($a, $b) => $b['at'] <=> $a['at']);

        return $hasil;
    }
}
