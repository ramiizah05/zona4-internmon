<?php

namespace Tests\Feature;

use Tests\TestCase;

class DemoLimaLangkahTest extends TestCase
{
    public function test_dari_pendataan_sampai_laporan(): void
    {
        // 1. Admin membuat akun, menempatkan, menunjuk pembimbing
        $this->sebagai('admin@contoh.id');
        $periode = collect($this->getJson('/api/v1/periode?per_page=100')->json('data'))->firstWhere('status', 'berjalan');
        $akun = $this->postJson('/api/v1/users', [
            'nama' => 'Peserta Demo', 'email' => 'Demo@Contoh.id', 'role' => 'peserta', 'nim' => '0000229999',
            'prodi_id' => 1, 'periode_id' => $periode['id'], 'jenis' => 'KP',
        ])->assertCreated()->assertJsonPath('data.email', 'demo@contoh.id')->json('data');
        $pb = collect($this->getJson('/api/v1/pembimbing')->json('data'))->firstWhere('nama', 'Budi Santoso');
        $this->postJson("/api/v1/peserta/{$akun['peserta_id']}/penempatan", [
            'unit_kerja_id' => 1, 'pembimbing_id' => $pb['id'], 'pendamping_ids' => [],
            'mulai' => $periode['tanggal_mulai'], 'selesai' => $periode['tanggal_selesai'],
        ])->assertOk()->assertJsonPath('data.pembimbing', 'Budi Santoso');

        // 2. Peserta wajib ganti password, lalu isi dan ajukan jurnal
        $this->sebagai('demo@contoh.id');
        $this->getJson('/api/v1/jurnal')->assertStatus(403);
        $this->putJson('/api/v1/auth/password', [
            'password_lama' => $akun['password_sementara'], 'password' => 'passwordbaru', 'password_konfirmasi' => 'passwordbaru',
        ])->assertOk();
        $this->sebagai('demo@contoh.id');
        $kegiatan = [['uraian' => 'Orientasi', 'jam_mulai' => '07:30', 'jam_selesai' => '11:30', 'milestone_id' => '']];
        $jurnal = $this->postJson('/api/v1/jurnal', ['tanggal' => self::HARI_INI, 'kegiatan' => $kegiatan])
            ->assertCreated()->assertJsonPath('data.menit', 240)->json('data');
        $this->postJson("/api/v1/jurnal/{$jurnal['id']}/ajukan")->assertStatus(422)
            ->assertJsonPath('message', 'Tidak ada absensi pada 22 Des 2026. Jurnal bisa diajukan setelah absensinya tercatat.');
        $this->postJson('/api/v1/absensi/check-in', ['latitude' => -3.4399872, 'longitude' => 104.2294182, 'akurasi' => 20])->assertCreated();
        $this->postJson("/api/v1/jurnal/{$jurnal['id']}/ajukan")->assertOk();
        $this->putJson("/api/v1/jurnal/{$jurnal['id']}", ['kegiatan' => $kegiatan])->assertStatus(422);

        // 3. Pembimbing minta revisi (wajib catatan), lalu menyetujui
        $url = "/api/v1/jurnal/{$jurnal['id']}/validasi";
        $this->sebagai('pembimbing@contoh.id');
        $this->postJson($url, ['status' => 'perlu_revisi'])->assertStatus(422)->assertJsonStructure(['errors' => ['catatan']]);
        $this->postJson($url, ['status' => 'perlu_revisi', 'catatan' => 'Lengkapi uraian.'])->assertOk();
        $this->sebagai('demo@contoh.id');
        $this->getJson('/api/v1/timesheet')->assertExactJson(['data' => []]);
        $this->assertSame('Jurnal perlu revisi', $this->getJson('/api/v1/notifikasi')->json('data.0.judul'));
        $this->putJson("/api/v1/jurnal/{$jurnal['id']}", ['kegiatan' => $kegiatan])->assertOk();
        $this->postJson("/api/v1/jurnal/{$jurnal['id']}/ajukan")->assertOk();
        $this->sebagai('pembimbing@contoh.id');
        $riwayat = $this->postJson($url, ['status' => 'disetujui'])->assertOk()->json('data.riwayat');
        $this->assertSame(['diajukan', 'perlu_revisi', 'diajukan', 'disetujui'], array_column($riwayat, 'status'));
        $this->sebagai('demo@contoh.id');
        $this->getJson('/api/v1/timesheet')->assertJsonPath('data.0.menit', 240);

        // 4. Pembimbing menilai dan memfinalisasi
        $nilai = "/api/v1/peserta/{$akun['peserta_id']}/penilaian";
        $this->sebagai('pembimbing@contoh.id');
        $kriteria = $this->getJson('/api/v1/kriteria')->json('data');
        $this->postJson("$nilai/finalisasi", ['skor' => []])->assertStatus(422)->assertJsonPath("errors.{$kriteria[0]['id']}", 'Skor wajib diisi.');
        $this->assertDatabaseMissing('penilaian', ['peserta_id' => $akun['peserta_id']]);
        $skor = array_fill_keys(array_column($kriteria, 'id'), 80);
        $this->putJson($nilai, ['skor' => [$kriteria[0]['id'] => 90.5]])->assertStatus(422);
        $this->putJson($nilai, ['skor' => $skor])->assertOk()->assertJsonPath('data.status', 'draft');
        $this->sebagai('demo@contoh.id');
        $this->getJson($nilai)->assertJsonPath('data.nilai_akhir', null);
        $this->sebagai('pembimbing@contoh.id');
        $this->postJson("$nilai/finalisasi", ['skor' => $skor, 'judul' => 'Dasbor pemantauan jaringan'])->assertOk()->assertJsonPath('data.nilai_akhir', 80);
        $this->putJson($nilai, ['skor' => $skor])->assertStatus(422);

        // 5. Admin melihat dashboard dan menyusun laporan
        $this->sebagai('admin@contoh.id');
        $this->getJson('/api/v1/dashboard/analitik')->assertOk()->assertJsonPath('data.total', 9)->assertJsonPath('data.jumlah_nilai', 3);
        foreach (['peserta', 'kehadiran', 'nilai'] as $jenis) {
            $rekap = $this->getJson("/api/v1/rekap?jenis=$jenis&periode_id={$periode['id']}&dari={$periode['tanggal_mulai']}&sampai=".self::HARI_INI)->assertOk();
            $this->assertNotEmpty($rekap->json('data'), $jenis);
        }
        $baris = collect($this->getJson("/api/v1/rekap?jenis=nilai&periode_id={$periode['id']}")->json('data'))->firstWhere('nama', 'Peserta Demo');
        $this->assertSame('Budi Santoso', $baris['pembimbing']);

        // Nilai terkunci; hanya admin yang bisa membuka, dan tercatat di audit log
        $this->sebagai('admin@contoh.id');
        $this->postJson("$nilai/buka", [])->assertStatus(422);
        $this->postJson("$nilai/buka", ['catatan' => 'Salah input.'])->assertOk()->assertJsonPath('data.status', 'draft');
        $aksi = array_column($this->getJson("/api/v1/peserta/{$akun['peserta_id']}")->json('data.audit'), 'aksi');
        $this->assertContains('Membuka kunci nilai', $aksi);
        $this->assertContains('Memfinalisasi nilai', $aksi);

        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.aktif', 7);
        $this->sebagai('pembimbing@contoh.id');
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonStructure(['data' => ['bimbingan', 'antrian', 'perhatian', 'izin_menunggu', 'belum_dinilai']]);
    }
}
