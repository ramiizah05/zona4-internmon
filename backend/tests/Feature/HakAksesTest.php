<?php

namespace Tests\Feature;

use App\Models\Peserta;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HakAksesTest extends TestCase
{
    public function test_menolak_tanpa_login(): void
    {
        foreach (['/api/v1/peserta', '/api/v1/jurnal', '/api/v1/files/1', '/api/v1/auth/me'] as $url) {
            $this->getJson($url)->assertStatus(401)->assertJson(['message' => 'Anda belum login.']);
        }
        // Tanpa header Accept pun tetap 401, bukan pengalihan atau error.
        $this->get('/api/v1/peserta')->assertStatus(401);
    }

    public function test_peserta_tidak_bisa_membuka_data_peserta_lain_dengan_mengganti_id(): void
    {
        $lain = $this->peserta('dewi@contoh.id');
        $jurnal = $lain->jurnal()->first();
        $this->sebagai('peserta@contoh.id');

        foreach (["/peserta/{$lain->id}", "/peserta/{$lain->id}/dokumen", "/peserta/{$lain->id}/penilaian",
            "/peserta/{$lain->id}/feedback", "/jurnal/{$jurnal->id}", "/jurnal?peserta_id={$lain->id}"] as $url) {
            $this->getJson("/api/v1$url")->assertStatus(403);
        }
        $this->putJson("/api/v1/jurnal/{$jurnal->id}", ['kegiatan' => []])->assertStatus(403);
        $this->postJson("/api/v1/jurnal/{$jurnal->id}/ajukan")->assertStatus(403);
        $this->postJson("/api/v1/peserta/{$lain->id}/dokumen", ['jenis' => 'proposal', 'file_id' => 1])->assertStatus(403);
        $this->getJson('/api/v1/users')->assertStatus(403);
        $this->getJson('/api/v1/peserta')->assertStatus(403);

        // peserta_id di query diabaikan untuk peserta: selalu datanya sendiri.
        $saya = $this->peserta('peserta@contoh.id')->id;
        $this->getJson("/api/v1/timesheet?peserta_id={$lain->id}")->assertOk();
        $milestone = $this->getJson("/api/v1/milestone?peserta_id={$lain->id}")->json('data');
        $this->assertSame([$saya], array_values(array_unique(array_column($milestone, 'peserta_id'))));
        $milik = $this->getJson('/api/v1/jurnal?per_page=100')->json('data');
        $this->assertSame([$saya], array_values(array_unique(array_column($milik, 'peserta_id'))));
    }

    public function test_pembimbing_hanya_melihat_bimbingannya(): void
    {
        $bukan = $this->peserta('rizky@contoh.id');
        $this->sebagai('pembimbing@contoh.id');
        $nama = array_column($this->getJson('/api/v1/peserta?per_page=100')->json('data'), 'nama');
        $this->assertContains('Andi Pratama', $nama);
        $this->assertNotContains('Rizky Ramadhan', $nama);
        $this->getJson("/api/v1/peserta/{$bukan->id}")->assertStatus(403);
        $this->getJson("/api/v1/absensi?peserta_id={$bukan->id}")->assertStatus(403);
        $this->postJson('/api/v1/jurnal/'.$bukan->jurnal()->where('status', 'diajukan')->value('id').'/validasi', ['status' => 'disetujui'])->assertStatus(403);
        $this->postJson("/api/v1/peserta/{$bukan->id}/penilaian/finalisasi", ['skor' => []])->assertStatus(403);
    }

    public function test_admin_melihat_analitik_dan_tidak_menilai(): void
    {
        $p = $this->peserta('peserta@contoh.id');
        $this->sebagai('admin@contoh.id');
        $this->putJson("/api/v1/peserta/{$p->id}/penilaian", ['skor' => []])->assertStatus(403);
        $this->getJson('/api/v1/jurnal')->assertStatus(403);

        $semua = $this->getJson('/api/v1/dashboard/analitik')->assertOk()->json('data');
        $this->assertSame(8, $semua['total']);
        $this->getJson("/api/v1/dashboard/analitik?periode_id={$p->periode_id}")->assertOk()
            ->assertJsonPath('data.total', Peserta::where('periode_id', $p->periode_id)->count());
        // Peran koordinator sudah dihapus.
        $this->postJson('/api/v1/users', ['nama' => 'X', 'email' => 'x@contoh.id', 'role' => 'koordinator'])->assertStatus(422)->assertJsonPath('errors.role', 'Pilih role.');

        foreach (['pembimbing@contoh.id', 'peserta@contoh.id'] as $email) {
            $this->sebagai($email);
            $this->getJson('/api/v1/dashboard/analitik')->assertStatus(403);
            $this->postJson('/api/v1/users', [])->assertStatus(403);
            $this->postJson('/api/v1/unit-kerja', ['nama' => 'X'])->assertStatus(403);
        }
    }

    public function test_akun_nonaktif_ditolak_dan_pendamping_tetap_membimbing(): void
    {
        $this->withHeader('Referer', 'http://localhost')
            ->postJson('/api/v1/auth/login', ['email' => 'nonaktif@contoh.id', 'password' => 'demo1234'])
            ->assertStatus(403)->assertJsonPath('errors.akun', 'nonaktif');

        $this->sebagai('admin@contoh.id');
        $budi = User::where('email', 'pembimbing@contoh.id')->firstOrFail();
        $this->putJson("/api/v1/users/{$budi->id}", ['aktif' => false])->assertOk();

        // Akun yang masih punya sesi langsung ditolak.
        $this->sebagai('pembimbing@contoh.id');
        $this->getJson('/api/v1/peserta')->assertStatus(403)->assertJsonPath('errors.akun', 'nonaktif');

        $this->sebagai('sari@contoh.id');
        $nama = array_column($this->getJson('/api/v1/peserta?per_page=100')->json('data'), 'nama');
        $this->assertContains('Andi Pratama', $nama);
        $this->getJson('/api/v1/peserta/'.$this->peserta('peserta@contoh.id')->id)->assertOk();
    }

    public function test_percobaan_login_dibatasi(): void
    {
        $this->withHeader('Referer', 'http://localhost');
        $benar = ['email' => 'peserta@contoh.id', 'password' => 'demo1234'];
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [...$benar, 'password' => 'salah'])->assertStatus(422);
        }
        $this->postJson('/api/v1/auth/login', $benar)->assertStatus(422)
            ->assertJsonPath('message', 'Terlalu banyak percobaan. Coba lagi dalam satu menit.');
        Carbon::setTestNow(now()->addSeconds(61));
        $this->postJson('/api/v1/auth/login', $benar)->assertOk()->assertJsonPath('data.role', 'peserta')
            ->assertJsonMissingPath('data.password');
    }

    public function test_wajib_ganti_password_menutup_semua_selain_auth(): void
    {
        $this->sebagai('putri@contoh.id');
        $this->getJson('/api/v1/jurnal')->assertStatus(403)->assertJsonPath('message', 'Ganti password dulu sebelum melanjutkan.');
        $this->getJson('/api/v1/auth/me')->assertOk();
        $this->putJson('/api/v1/auth/password', ['password_lama' => 'salah', 'password' => 'pendek', 'password_konfirmasi' => 'x'])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['password_lama', 'password', 'password_konfirmasi']]);
        $this->putJson('/api/v1/auth/password', ['password_lama' => 'demo1234', 'password' => 'passwordbaru', 'password_konfirmasi' => 'passwordbaru'])->assertOk();
        $this->getJson('/api/v1/jurnal')->assertOk();
    }
}
