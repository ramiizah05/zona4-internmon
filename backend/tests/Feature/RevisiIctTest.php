<?php

namespace Tests\Feature;

use App\Models\Peserta;
use App\Models\User;
use App\Services\Cetak;
use App\Support\Aturan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class RevisiIctTest extends TestCase
{
    private function foto(int $lebar = 300, int $tinggi = 200): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'uji');
        imagepng(imagecreatetruecolor($lebar, $tinggi), $path);

        return new UploadedFile($path, 'saya.png', null, null, true);
    }

    /** Data yang dikirim ke tampilan PDF terakhir. */
    private function tangkap(string $view): object
    {
        $hasil = new class
        {
            public array $data = [];
        };
        View::composer("cetak.$view", function ($v) use ($hasil) {
            $hasil->data = $v->getData();
        });

        return $hasil;
    }

    public function test_beberapa_pembimbing_membimbing_tetapi_hanya_satu_yang_menilai(): void
    {
        $this->sebagai('admin@contoh.id');
        $tempat = ['unit_kerja_id' => 1, 'pembimbing_id' => 2, 'mulai' => '2026-12-01', 'selesai' => '2027-01-30'];
        $this->postJson('/api/v1/peserta/6/penempatan', [...$tempat, 'pendamping_ids' => [2]])->assertStatus(422)
            ->assertJsonPath('errors', ['pendamping_ids.0' => 'Pendamping harus berbeda dari pembimbing utama.']);
        $this->postJson('/api/v1/peserta/6/penempatan', [...$tempat, 'pendamping_ids' => [13]])->assertStatus(422);
        $this->postJson('/api/v1/peserta/6/penempatan', [...$tempat, 'pendamping_ids' => [3]])->assertOk()
            ->assertJsonPath('data.pembimbing', 'Budi Santoso, Sari Wulandari')->assertJsonPath('data.penilai', 'Budi Santoso');
        $this->assertDatabaseHas('notifications', ['user_id' => 3, 'judul' => 'Peserta baru ditempatkan', 'tautan' => '/bimbingan/6']);

        // Andi punya pembimbing utama Budi dan pendamping Sari.
        $andi = $this->peserta('peserta@contoh.id');
        $jurnal = $andi->jurnal()->where('status', 'diajukan')->first();
        $this->sebagai('sari@contoh.id');
        $this->postJson("/api/v1/jurnal/{$jurnal->id}/validasi", ['status' => 'disetujui'])->assertOk();
        $this->getJson("/api/v1/peserta/{$andi->id}/penilaian")->assertOk();
        foreach (['putJson' => '', 'postJson' => '/finalisasi'] as $cara => $akhir) {
            $this->$cara("/api/v1/peserta/{$andi->id}/penilaian$akhir", ['skor' => []])->assertStatus(403)
                ->assertJsonPath('message', 'Nilai hanya diberikan oleh Budi Santoso sebagai pembimbing utama.');
        }
        User::whereKey(2)->update(['aktif' => false]);
        $this->putJson("/api/v1/peserta/{$andi->id}/penilaian", ['skor' => []])->assertOk();

        // Pengajuan peserta dikabarkan ke semua pembimbingnya.
        User::whereKey(2)->update(['aktif' => true]);
        $this->sebagai('peserta@contoh.id');
        $this->postJson('/api/v1/izin', ['jenis' => 'sakit', 'mulai' => '2026-12-22', 'selesai' => '2026-12-22', 'alasan' => 'Demam'])->assertCreated();
        $this->assertSame([2, 3], DB::table('notifications')->where('isi', 'Andi Pratama mengajukan sakit.')->orderBy('user_id')->pluck('user_id')->all());
    }

    public function test_formulir_penilaian_dihitung_seperti_lembar_aslinya(): void
    {
        $andi = $this->peserta('peserta@contoh.id');
        $cetak = "/api/v1/peserta/{$andi->id}/penilaian/cetak";
        $pdf = $this->tangkap('penilaian');
        $this->sebagai('peserta@contoh.id');
        $this->getJson($cetak)->assertStatus(422);
        $this->sebagai('pembimbing@contoh.id');
        $this->get($cetak)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertNull($pdf->data['total'], 'formulir kosong tetap bisa dicetak');

        // (90 + 80 + 2x70 + 60 + 5x85) / 10 = 79,5 dan (4x75 + 6x88) / 10 = 82,8; rata-ratanya 81,15.
        $skor = array_combine(range(1, 7), [90, 80, 70, 60, 85, 75, 88]);
        $this->postJson("/api/v1/peserta/{$andi->id}/penilaian/finalisasi", ['skor' => $skor, 'judul' => 'Dasbor jaringan'])
            ->assertOk()->assertJsonPath('data.nilai_akhir', 81.15);
        $this->sebagai('peserta@contoh.id');
        $this->assertStringStartsWith('%PDF', $this->get($cetak)->assertOk()->getContent());
        $this->assertSame([79.5, 82.8], array_column($pdf->data['bagian'], 'nilai'));
        $this->assertSame([81.15, 'Budi Santoso', '22 Des 2026'], [$pdf->data['total'], $pdf->data['penilai'], $pdf->data['tanggal']]);
        $this->assertSame(['A', 'B', 'B', 'C', 'D'], array_map(fn ($n) => Aturan::predikat($n)[0], [80, 79, 70.5, 60, 59]));

        $this->sebagai('dewi@contoh.id');
        $this->getJson($cetak)->assertStatus(403);
    }

    public function test_nilai_lama_tanpa_kelompok_tetap_bisa_dicetak(): void
    {
        $p = $this->peserta('yoga@contoh.id');
        DB::table('penilaian_detail')->update(['kelompok' => null]);
        $this->assertStringStartsWith('%PDF', Cetak::penilaian($p));
    }

    public function test_presensi_dicetak_per_bulan_atau_seluruhnya(): void
    {
        $andi = $this->peserta('peserta@contoh.id');
        $pdf = $this->tangkap('presensi');
        $url = "/api/v1/absensi/cetak?peserta_id={$andi->id}";
        foreach (['peserta@contoh.id' => 200, 'pembimbing@contoh.id' => 200, 'admin@contoh.id' => 200] as $email => $status) {
            $this->sebagai($email);
            $this->get($url)->assertStatus($status)->assertHeader('Content-Type', 'application/pdf');
        }
        $semua = count($pdf->data['baris']);
        $this->assertSame($andi->absensi()->count(), $semua);
        $this->get("$url&bulan=2026-11")->assertOk();
        $this->assertSame($andi->absensi()->where('tanggal', '<', '2026-12-01')->count(), count($pdf->data['baris']));
        $this->getJson("$url&bulan=2026-13")->assertStatus(422);
        $this->getJson('/api/v1/absensi/cetak?peserta_id=6')->assertStatus(422)->assertJsonPath('message', 'Peserta ini belum punya lokasi penugasan.');
        $this->sebagai('pembimbing@contoh.id');
        $this->getJson('/api/v1/absensi/cetak?peserta_id=5')->assertStatus(403);
    }

    public function test_masa_magang_hanya_diubah_admin_dan_pembimbing(): void
    {
        $andi = $this->peserta('peserta@contoh.id');
        $t = $andi->penempatanAktif;
        $url = "/api/v1/peserta/{$andi->id}/masa";
        $baru = ['mulai' => $t->mulai, 'selesai' => '2027-03-31'];
        $this->sebagai('peserta@contoh.id');
        $this->putJson($url, $baru)->assertStatus(403);
        $this->sebagai('pembimbing@contoh.id');
        $this->putJson('/api/v1/peserta/5/masa', $baru)->assertStatus(403);
        $this->putJson($url, ['mulai' => $t->mulai, 'selesai' => '2026-12-05'])->assertStatus(422)->assertJsonPath('errors.selesai', 'Sudah ada absensi atau jurnal sampai 21 Des 2026.');
        $this->putJson($url, $baru)->assertOk()->assertJsonPath('data.penempatan.selesai', '2027-03-31');
        $this->assertDatabaseHas('audit_log', ['aksi' => 'Mengubah masa magang', 'peserta_id' => $andi->id, 'user_id' => 2]);
        $this->sebagai('peserta@contoh.id');
        $this->getJson("/api/v1/peserta/{$andi->id}")->assertJsonPath('data.penempatan.selesai', '2027-03-31');
    }

    public function test_riwayat_aktivitas_untuk_pembimbing(): void
    {
        $andi = $this->peserta('peserta@contoh.id');
        $url = "/api/v1/peserta/{$andi->id}/aktivitas";
        $this->sebagai('peserta@contoh.id');
        $this->getJson($url)->assertStatus(403);
        $this->sebagai('pembimbing@contoh.id');
        $semua = $this->getJson("$url?per_page=100")->assertOk()->json('data');
        $this->assertSame(collect($semua)->pluck('at')->sortDesc()->values()->all(), array_column($semua, 'at'));
        $this->assertEqualsCanonicalizing(['absensi', 'jurnal', 'izin'], array_values(array_unique(array_column($semua, 'jenis'))));
        $this->getJson("$url?filter[jenis]=izin")->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/peserta/5/aktivitas')->assertStatus(403);
    }

    public function test_foto_profil_disimpan_ulang_dan_hanya_terlihat_yang_berhak(): void
    {
        Storage::fake('local');
        $kirim = fn ($f) => $this->post('/api/v1/auth/foto', ['foto' => $f], ['Accept' => 'application/json']);
        $this->sebagai('peserta@contoh.id');
        $bukan = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($bukan, '<?php echo 1;');
        $kirim(new UploadedFile($bukan, 'a.png', null, null, true))->assertStatus(422);
        $kirim($this->foto(20, 20))->assertStatus(422);
        $kirim($this->foto())->assertOk();
        $url = $kirim($this->foto())->assertOk()->json('data.foto');
        $this->assertCount(1, Storage::disk('local')->allFiles('berkas'), 'foto lama ikut terhapus');
        $this->assertSame([512, 512], array_slice(getimagesizefromstring($this->get($url)->assertOk()->streamedContent()), 0, 2));

        foreach (['dewi@contoh.id' => 403, 'pembimbing@contoh.id' => 200, 'admin@contoh.id' => 200] as $email => $status) {
            $this->sebagai($email);
            $this->get($url)->assertStatus($status);
        }
        $this->sebagai('peserta@contoh.id');
        $this->deleteJson('/api/v1/auth/foto')->assertOk()->assertJsonPath('data.foto', null);
        $this->assertSame([], Storage::disk('local')->allFiles('berkas'));
    }

    public function test_admin_membuat_akun_dengan_password_pilihan(): void
    {
        $this->sebagai('admin@contoh.id');
        $akun = ['nama' => 'Peserta Baru', 'email' => 'baru@contoh.id', 'role' => 'peserta', 'nim' => '0000229998', 'prodi_id' => 1, 'periode_id' => 2, 'jenis' => 'KP'];
        $this->postJson('/api/v1/users', [...$akun, 'password' => 'pendek'])->assertStatus(422)->assertJsonPath('errors.password', 'Password minimal 8 karakter.');
        $this->postJson('/api/v1/users', [...$akun, 'password' => 'magang2026'])->assertCreated()
            ->assertJsonPath('data.password_sementara', 'magang2026')->assertJsonPath('data.wajib_ganti_password', true);
        $this->withHeader('Referer', 'http://localhost')->postJson('/api/v1/auth/login', ['email' => 'baru@contoh.id', 'password' => 'magang2026'])->assertOk();
    }

    public function test_hapus_akun(): void
    {
        Storage::fake('local');
        $andi = $this->peserta('peserta@contoh.id');
        $this->sebagai('peserta@contoh.id');
        $this->post('/api/v1/auth/foto', ['foto' => $this->foto()], ['Accept' => 'application/json'])->assertOk();
        $this->deleteJson('/api/v1/users/6')->assertStatus(403);

        $this->sebagai('admin@contoh.id');
        $this->deleteJson('/api/v1/users/1')->assertStatus(422)->assertJsonPath('message', 'Anda tidak bisa menghapus akun sendiri.');
        $this->deleteJson('/api/v1/users/2')->assertStatus(422)->assertJsonPath('message', 'Akun ini tercatat di data peserta, jadi tidak bisa dihapus. Nonaktifkan saja.');
        // Yoga (pengguna 11) adalah peserta 7.
        $lain = DB::table('jurnal')->whereNotIn('peserta_id', [$andi->id, 7])->count();
        foreach ([$andi->user_id, 11, 13] as $id) {
            $this->deleteJson("/api/v1/users/$id")->assertOk();
            $this->assertDatabaseMissing('users', ['id' => $id]);
        }
        $this->assertNull(Peserta::find($andi->id));
        $this->assertSame([], Storage::disk('local')->allFiles('berkas'));
        foreach (['absensi', 'jurnal', 'izin', 'milestone', 'penempatan'] as $tabel) {
            $this->assertDatabaseMissing($tabel, ['peserta_id' => $andi->id]);
        }
        $this->assertSame($lain, DB::table('jurnal')->count());
        $this->assertDatabaseHas('audit_log', ['aksi' => 'Menghapus akun', 'objek_user_id' => $andi->user_id, 'user_id' => 1]);
    }
}
