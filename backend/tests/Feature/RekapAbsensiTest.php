<?php

namespace Tests\Feature;

use App\Models\Peserta;
use App\Services\Kelengkapan;
use Tests\TestCase;

class RekapAbsensiTest extends TestCase
{
    private const HARI_ALPA = '2026-11-30';

    /** Andi hadir setiap hari; hari pertamanya dihapus supaya menjadi alpa. */
    private function andiDenganAlpa(bool $jurnalDihapus = true): Peserta
    {
        $andi = $this->peserta('peserta@contoh.id');
        $andi->absensi()->where('tanggal', self::HARI_ALPA)->delete();
        if ($jurnalDihapus) {
            $andi->jurnal()->where('tanggal', self::HARI_ALPA)->get()->each(function ($j) {
                $j->kegiatan()->delete();
                $j->delete();
            });
        }

        return $andi;
    }

    private function rekap(Peserta $p): array
    {
        return $this->getJson("/api/v1/absensi?peserta_id={$p->id}")->assertOk()->json('data.rekap');
    }

    public function test_pindah_penempatan_tidak_menghilangkan_absensi_lama(): void
    {
        $andi = $this->peserta('peserta@contoh.id');
        $t = $andi->penempatanAktif;
        $this->sebagai('admin@contoh.id');
        $url = "/api/v1/peserta/{$andi->id}/penempatan";
        $pindah = ['unit_kerja_id' => 2, 'pembimbing_id' => 3, 'pendamping_ids' => [2], 'mulai' => self::HARI_INI, 'selesai' => $t->selesai];
        $this->postJson($url, $pindah)->assertStatus(422)->assertJsonPath('errors.mulai', 'Sudah ada absensi atau jurnal sejak 30 Nov 2026.');
        $this->postJson($url, [...$pindah, 'mulai' => $t->mulai, 'selesai' => '2026-12-10'])->assertStatus(422)
            ->assertJsonPath('errors.selesai', 'Sudah ada absensi atau jurnal sampai 21 Des 2026.');
        $this->assertSame($t->id, $andi->penempatanAktif()->first()->id, 'penempatan lama tidak berubah kalau ditolak');

        $this->sebagai('pembimbing@contoh.id');
        $sebelum = $this->rekap($andi);
        $this->sebagai('admin@contoh.id');
        $this->postJson($url, [...$pindah, 'mulai' => $t->mulai])->assertOk()->assertJsonPath('data.unit_kerja', 'PEP Limau Field');
        $this->sebagai('pembimbing@contoh.id');
        $this->assertSame($sebelum, $this->rekap($andi));
        $this->assertGreaterThan(10, $sebelum['hadir']);
    }

    public function test_pembimbing_mencatatkan_absensi_di_hari_alpa(): void
    {
        $andi = $this->andiDenganAlpa();
        $isi = ['peserta_id' => $andi->id, 'tanggal' => self::HARI_ALPA, 'check_in' => '07:30', 'check_out' => '16:00', 'alasan' => 'HP mati'];
        foreach (['peserta@contoh.id', 'admin@contoh.id'] as $email) {
            $this->sebagai($email);
            $this->postJson('/api/v1/absensi', $isi)->assertStatus(403);
        }
        $this->sebagai('pembimbing@contoh.id');
        $this->assertSame(1, $this->rekap($andi)['alpa']);
        $this->postJson('/api/v1/absensi', [...$isi, 'peserta_id' => 5])->assertStatus(403);
        $this->postJson('/api/v1/absensi', [...$isi, 'alasan' => ' '])->assertStatus(422)->assertJsonPath('errors.alasan', 'Alasan wajib diisi.');
        $this->postJson('/api/v1/absensi', [...$isi, 'check_in' => '25:00'])->assertStatus(422)->assertJsonStructure(['errors' => ['check_in']]);
        $this->postJson('/api/v1/absensi', [...$isi, 'check_out' => '07:00'])->assertStatus(422)->assertJsonPath('errors.check_out', 'Harus setelah jam check-in (07:30).');
        // Sudah ada absensi, akhir pekan, hari ini, besok, dan sebelum masa magang.
        foreach (['2026-12-01', '2026-12-05', self::HARI_INI, '2026-12-23', '2026-11-27'] as $tanggal) {
            $this->postJson('/api/v1/absensi', [...$isi, 'tanggal' => $tanggal])->assertStatus(422)
                ->assertJsonPath('message', 'Absensi hanya bisa dicatatkan untuk hari yang berstatus alpa.');
        }

        $this->postJson('/api/v1/absensi', $isi)->assertCreated()->assertJsonPath('data.status', 'terlambat')->assertJsonPath('data.check_out', '16:00');
        $rekap = $this->rekap($andi);
        $this->assertSame([0, 100], [$rekap['alpa'], $rekap['persen']]);
        $this->postJson('/api/v1/absensi', $isi)->assertStatus(422);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'Mencatatkan absensi', 'peserta_id' => $andi->id, 'user_id' => 2, 'baru' => '30 Nov 2026: 07:30–16:00. Alasan: HP mati']);
        $this->assertDatabaseHas('notifications', ['user_id' => $andi->user_id, 'judul' => 'Absensi dicatatkan']);
        $this->assertContains('Budi Santoso mencatatkan absensi Andi Pratama', array_column($this->getJson("/api/v1/peserta/{$andi->id}/aktivitas?per_page=100")->json('data'), 'teks'));
    }

    public function test_hari_tanpa_check_out_menurunkan_persentase_dan_tampil_di_laporan(): void
    {
        $andi = $this->peserta('peserta@contoh.id');
        $jumlah = $andi->absensi()->count();
        $andi->absensi()->whereIn('tanggal', ['2026-12-01', '2026-12-02'])->update(['check_out' => null]);
        $this->sebagai('pembimbing@contoh.id');
        $rekap = $this->rekap($andi);
        $this->assertSame(2, $rekap['belum_lengkap']);
        $this->assertEquals(round(($jumlah - 2) / $jumlah * 100, 1), $rekap['persen']);
        $baris = collect($this->getJson('/api/v1/rekap?jenis=kehadiran&dari=2026-12-01&sampai=2026-12-22')->json('data'))->firstWhere('nama', 'Andi Pratama');
        $this->assertSame(2, $baris['belum_lengkap']);
    }

    public function test_jurnal_di_hari_alpa_hanya_bisa_jadi_draft(): void
    {
        $andi = $this->andiDenganAlpa();
        $kegiatan = [['uraian' => 'Kerja', 'jam_mulai' => '08:00', 'jam_selesai' => '16:00']];
        $this->sebagai('peserta@contoh.id');
        $id = $this->postJson('/api/v1/jurnal', ['tanggal' => self::HARI_ALPA, 'kegiatan' => $kegiatan])->assertCreated()->json('data.id');
        $this->postJson("/api/v1/jurnal/$id/ajukan")->assertStatus(422)
            ->assertJsonPath('message', 'Tidak ada absensi pada 30 Nov 2026. Jurnal bisa diajukan setelah absensinya tercatat.');

        $this->sebagai('pembimbing@contoh.id');
        $this->postJson('/api/v1/absensi', ['peserta_id' => $andi->id, 'tanggal' => self::HARI_ALPA, 'check_in' => '07:00', 'check_out' => '16:00', 'alasan' => 'GPS bermasalah'])->assertCreated();
        $this->sebagai('peserta@contoh.id');
        $this->postJson("/api/v1/jurnal/$id/ajukan")->assertOk();

        // Akhir pekan tidak punya absensi, jadi jurnalnya tetap boleh diajukan.
        $sabtu = $this->postJson('/api/v1/jurnal', ['tanggal' => '2026-12-05', 'kegiatan' => $kegiatan])->assertCreated()->json('data.id');
        $this->postJson("/api/v1/jurnal/$sabtu/ajukan")->assertOk();
    }

    public function test_jurnal_lama_di_hari_alpa_tidak_bisa_disetujui_dan_tidak_menahan_penutupan(): void
    {
        $andi = $this->andiDenganAlpa(jurnalDihapus: false);
        $andi->jurnal()->where('tanggal', '!=', self::HARI_ALPA)->update(['status' => 'disetujui']);
        $jurnal = $andi->jurnal()->where('tanggal', self::HARI_ALPA)->first();
        $jurnal->update(['status' => 'diajukan']);
        $url = "/api/v1/jurnal/{$jurnal->id}/validasi";
        $this->sebagai('pembimbing@contoh.id');
        $this->postJson($url, ['status' => 'disetujui'])->assertStatus(422)
            ->assertJsonPath('message', 'Tidak ada absensi pada 30 Nov 2026. Catatkan dulu absensinya di detail peserta, atau minta revisi.');
        $syarat = fn () => Kelengkapan::untuk($andi->fresh())[1];
        $this->assertSame(['label' => '1 jurnal belum disetujui', 'ok' => false], $syarat());
        $this->postJson($url, ['status' => 'perlu_revisi', 'catatan' => 'Anda tidak hadir.'])->assertOk();
        $this->assertTrue($syarat()['ok']);
    }
}
