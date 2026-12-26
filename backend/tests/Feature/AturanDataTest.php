<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PerguruanTinggiSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AturanDataTest extends TestCase
{
    /** Titik PEP Prabumulih Field, lokasi penugasan peserta@contoh.id. */
    private const DI_LOKASI = ['latitude' => -3.4399872, 'longitude' => 104.2294182, 'akurasi' => 20];

    public function test_check_in_sekali_sehari_dengan_jam_server(): void
    {
        $this->sebagai('peserta@contoh.id');
        $this->postJson('/api/v1/absensi/check-in', [...self::DI_LOKASI, 'check_in' => '05:00', 'tanggal' => '2026-12-01'])->assertCreated()
            ->assertJsonPath('data.check_in', '07:05')->assertJsonPath('data.tanggal', self::HARI_INI)->assertJsonPath('data.status', 'hadir');
        $this->postJson('/api/v1/absensi/check-in', self::DI_LOKASI)->assertStatus(422)->assertJsonPath('message', 'Anda sudah check-in hari ini.');
        Carbon::setTestNow(now()->setTime(16, 30));
        $this->postJson('/api/v1/absensi/check-out', self::DI_LOKASI)->assertOk()->assertJsonPath('data.check_out', '16:30');
        $this->postJson('/api/v1/absensi/check-out', self::DI_LOKASI)->assertStatus(422)->assertJsonPath('message', 'Anda sudah check-out hari ini.');
    }

    public function test_absensi_hanya_dalam_radius_200_meter(): void
    {
        // Satu derajat lintang kira-kira 111.195 m.
        $utara = fn (float $meter) => [...self::DI_LOKASI, 'latitude' => self::DI_LOKASI['latitude'] + $meter / 111195];
        $this->sebagai('peserta@contoh.id');
        $this->getJson('/api/v1/absensi')->assertJsonPath('data.area', ['nama' => 'PEP Prabumulih Field', 'latitude' => -3.4399872, 'longitude' => 104.2294182, 'radius' => 200]);

        $url = '/api/v1/absensi/check-in';
        $takTerbaca = 'Lokasi perangkat tidak terbaca. Aktifkan lokasi, lalu coba lagi.';
        $this->postJson($url)->assertStatus(422)->assertJsonPath('message', $takTerbaca);
        $this->postJson($url, [...self::DI_LOKASI, 'latitude' => ['x']])->assertStatus(422)->assertJsonPath('message', $takTerbaca);
        $this->postJson($url, [...self::DI_LOKASI, 'akurasi' => 201])->assertStatus(422)
            ->assertJsonPath('message', 'Lokasi perangkat belum akurat (±201 m). Nyalakan GPS atau Wi-Fi, lalu coba lagi.');
        $this->postJson($url, $utara(204.5))->assertStatus(422)
            ->assertJsonPath('message', 'Anda berada 205 m dari PEP Prabumulih Field. Absensi hanya bisa dalam radius 200 m.');
        $this->assertDatabaseMissing('absensi', ['tanggal' => self::HARI_INI]);
        $this->postJson($url, $utara(195))->assertCreated();

        $this->postJson('/api/v1/absensi/check-out', $utara(300))->assertStatus(422);
        $this->assertDatabaseHas('absensi', ['tanggal' => self::HARI_INI, 'check_out' => null]);
        $this->postJson('/api/v1/absensi/check-out', $utara(195))->assertOk();
    }

    public function test_titik_absensi_diatur_admin_per_lokasi(): void
    {
        $this->sebagai('admin@contoh.id');
        $this->postJson('/api/v1/unit-kerja', ['nama' => 'Baru', 'latitude' => '-3.44'])->assertStatus(422)->assertJsonPath('errors.longitude', 'Longitude wajib diisi.');
        $this->postJson('/api/v1/unit-kerja', ['nama' => 'Baru', 'latitude' => '-91', 'longitude' => '104'])->assertStatus(422)->assertJsonPath('errors.latitude', 'Latitude tidak valid.');
        $this->putJson('/api/v1/unit-kerja/1', ['nama' => 'Prabumulih', 'latitude' => '', 'longitude' => ''])->assertOk()->assertJsonPath('data.latitude', null);
        $this->sebagai('peserta@contoh.id');
        $this->postJson('/api/v1/absensi/check-in', self::DI_LOKASI)->assertStatus(422)->assertJsonPath('message', 'Titik absensi Prabumulih belum diatur. Hubungi Admin.');

        // Area mengikuti titik lokasi penugasan peserta, bukan lokasi lain.
        $this->sebagai('admin@contoh.id');
        $this->putJson('/api/v1/unit-kerja/1', ['nama' => 'Prabumulih', 'latitude' => '-3.5', 'longitude' => '104.3'])->assertOk();
        $this->sebagai('peserta@contoh.id');
        $this->postJson('/api/v1/absensi/check-in', self::DI_LOKASI)->assertStatus(422);
        $this->postJson('/api/v1/absensi/check-in', ['latitude' => -3.5, 'longitude' => 104.3, 'akurasi' => 10])->assertCreated();
    }

    public function test_hari_libur_tidak_bisa_check_in(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25T07:00:00+07:00'));
        $this->sebagai('peserta@contoh.id');
        $this->postJson('/api/v1/absensi/check-in')->assertStatus(422)->assertJsonPath('message', 'Hari ini bukan hari kerja.');
    }

    public function test_jurnal_satu_per_tanggal_dan_yang_disetujui_terkunci(): void
    {
        $this->sebagai('peserta@contoh.id');
        $setuju = collect($this->getJson('/api/v1/jurnal?per_page=100')->json('data'))->firstWhere('status', 'disetujui');
        $this->putJson("/api/v1/jurnal/{$setuju['id']}", ['kegiatan' => $setuju['kegiatan']])->assertStatus(422)
            ->assertJsonPath('message', 'Jurnal yang disetujui sudah terkunci.');
        $this->postJson('/api/v1/jurnal', ['tanggal' => $setuju['tanggal'], 'kegiatan' => []])->assertStatus(422);
        $this->postJson('/api/v1/jurnal', ['tanggal' => '2026-12-23', 'kegiatan' => []])->assertStatus(422)->assertJsonStructure(['errors' => ['tanggal']]);
    }

    public function test_kesalahan_kegiatan_ditunjuk_per_baris(): void
    {
        $this->sebagai('peserta@contoh.id');
        $k = fn ($mulai, $selesai, $uraian = 'Kerja') => ['uraian' => $uraian, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai];
        $r = $this->postJson('/api/v1/jurnal', ['tanggal' => self::HARI_INI, 'kegiatan' => [$k('08:00', '10:00'), $k('09:00', '11:00', '')]])
            ->assertStatus(422)->json('errors');
        $this->assertSame('Jam tumpang tindih dengan kegiatan 1.', $r['kegiatan.1.jam_mulai']);
        $this->assertSame('Uraian kegiatan wajib diisi.', $r['kegiatan.1.uraian']);
        $this->postJson('/api/v1/jurnal', ['tanggal' => self::HARI_INI, 'kegiatan' => [$k('06:00', '18:01')]])
            ->assertStatus(422)->assertJsonPath('errors.kegiatan', 'Total jam kegiatan maksimal 12 jam per hari.');
        $this->assertDatabaseMissing('jurnal', ['tanggal' => self::HARI_INI, 'peserta_id' => $this->peserta('peserta@contoh.id')->id]);
    }

    public function test_absensi_tanpa_check_out_tidak_dihitung_sampai_dikoreksi(): void
    {
        $dewi = $this->peserta('dewi@contoh.id');
        $this->sebagai('pembimbing@contoh.id');
        $url = "/api/v1/absensi?peserta_id={$dewi->id}";
        $sebelum = $this->getJson($url)->json('data');
        $bolong = collect($sebelum['hari'])->firstWhere('status', 'belum_lengkap');
        $this->assertNotNull($bolong);
        $this->putJson("/api/v1/absensi/{$bolong['id']}", ['check_out' => '05:00'])->assertStatus(422)->assertJsonStructure(['errors' => ['check_out']]);
        $this->putJson("/api/v1/absensi/{$bolong['id']}", ['check_out' => '16:00'])->assertOk();
        $this->assertSame(0, $this->getJson($url)->json('data.rekap.belum_lengkap'));
    }

    public function test_daftar_mengikuti_konvensi(): void
    {
        $this->sebagai('admin@contoh.id');
        $this->getJson('/api/v1/users?per_page=1000')->assertOk()->assertJsonPath('meta.per_page', 100)->assertJsonPath('meta.total', 12);
        $this->getJson('/api/v1/users?per_page=5&page=2&sort=-nama')->assertOk()->assertJsonPath('meta.page', 2)->assertJsonCount(5, 'data');
        $this->getJson('/api/v1/users?q=budi')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/users?filter[role]=pembimbing&filter[aktif]=false')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/peserta?filter[unit_kerja_id]=belum')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/users?q[]=a&sort[]=b&filter=c')->assertOk();
    }

    public function test_master_data(): void
    {
        $this->sebagai('admin@contoh.id');
        $this->postJson('/api/v1/periode', ['nama' => 'P', 'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-01-01'])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['tanggal_selesai']]);
        $this->getJson('/api/v1/periode')->assertJsonPath('data.1.status', 'berjalan')->assertJsonPath('data.1.jumlah_peserta', 6);
    }

    public function test_admin_menambah_lokasi_penugasan_dan_memakainya(): void
    {
        $this->sebagai('admin@contoh.id');
        $this->assertSame(array_column(DatabaseSeeder::LOKASI, 'wilayah'), $this->getJson('/api/v1/unit-kerja?sort=id')->json('data.*.wilayah'));

        $this->postJson('/api/v1/unit-kerja', ['nama' => ''])->assertStatus(422)->assertJsonPath('errors.nama', 'Nama lokasi wajib diisi.');
        $this->postJson('/api/v1/unit-kerja', ['nama' => 'pep limau field'])->assertStatus(422)->assertJsonPath('errors.nama', 'Nama lokasi sudah ada.');
        $id = $this->postJson('/api/v1/unit-kerja', ['nama' => 'Keuangan', 'wilayah' => 'Palembang'])->assertCreated()->assertJsonPath('data.wilayah', 'Palembang')->json('data.id');
        $this->postJson('/api/v1/unit-kerja', ['nama' => 'Legal'])->assertCreated();
        $this->putJson("/api/v1/unit-kerja/$id", ['nama' => 'Finance'])->assertOk()->assertJsonPath('data.nama', 'Finance');

        // Pembimbing hanya bisa dipilih di lokasinya sendiri; saat ia pindah, peserta aktifnya ikut.
        $tempat = ['unit_kerja_id' => $id, 'pembimbing_id' => 2, 'mulai' => '2026-12-22', 'selesai' => '2027-01-22'];
        $this->postJson('/api/v1/peserta/6/penempatan', $tempat)->assertStatus(422)
            ->assertJsonPath('errors.pembimbing_id', 'Pilih pembimbing yang bertugas di lokasi ini.');
        $this->putJson('/api/v1/users/2', ['unit_kerja_id' => ''])->assertStatus(422)->assertJsonPath('errors.unit_kerja_id', 'Pilih lokasi penugasan.');
        $this->putJson('/api/v1/users/2', ['unit_kerja_id' => $id])->assertOk()->assertJsonPath('data.unit_kerja', 'Finance');
        $lokasi = DB::table('penempatan')->orderBy('peserta_id')->pluck('unit_kerja_id', 'peserta_id')->all();
        $this->assertSame([1 => $id, 2 => $id, 3 => 2, 4 => $id, 5 => 2, 7 => 1, 8 => 2], $lokasi);
        $this->postJson('/api/v1/peserta/6/penempatan', $tempat)->assertOk()->assertJsonPath('data.unit_kerja', 'Finance');
        $this->deleteJson("/api/v1/unit-kerja/$id")->assertStatus(422)->assertJsonPath('message', 'Finance masih dipakai data lain, jadi tidak bisa dihapus.');
    }

    public function test_akun_pembimbing_wajib_punya_lokasi(): void
    {
        $this->sebagai('admin@contoh.id');
        $akun = ['nama' => 'Pembimbing Baru', 'email' => 'baru@contoh.id', 'role' => 'pembimbing'];
        $this->postJson('/api/v1/users', $akun)->assertStatus(422)->assertJsonPath('errors.unit_kerja_id', 'Pilih lokasi penugasan.');
        $this->postJson('/api/v1/users', [...$akun, 'unit_kerja_id' => 2])->assertCreated()->assertJsonPath('data.unit_kerja', 'PEP Limau Field');
        $this->assertContains('Pembimbing Baru', collect($this->getJson('/api/v1/unit-kerja')->json('data'))->firstWhere('nama', 'PEP Limau Field')['pembimbing']);
    }

    public function test_lokasi_awal_tersedia_tanpa_mode_demo(): void
    {
        config(['internmon.akun_contoh' => false]);
        DB::table('penempatan')->delete();
        DB::table('users')->update(['unit_kerja_id' => null]);
        DB::table('unit_kerja')->delete();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(array_column(DatabaseSeeder::LOKASI, 'nama'), DB::table('unit_kerja')->orderBy('id')->pluck('nama')->all());
    }

    public function test_unsri_dan_10_kampus_teratas_tersedia_beserta_prodinya(): void
    {
        $pilihan = $this->getJson('/api/v1/pendaftaran/pilihan')->assertOk()->json('data');
        $prodi = collect($pilihan['prodi'])->groupBy('universitas_id')->map->pluck('nama');
        $kampus = collect($pilihan['universitas'])->pluck('id', 'nama')->reject(fn ($id, $nama) => str_contains($nama, 'Contoh'));
        $this->assertCount(11, $kampus);
        foreach ($kampus as $id) {
            $this->assertGreaterThan(45, $prodi[$id]->count());
        }
        $this->assertContains('Teknik Pertambangan', $prodi[$kampus['Universitas Sriwijaya']]);
        $this->assertContains('Teknik Komputer (D3)', $prodi[$kampus['Universitas Sriwijaya']]);
        $this->assertContains('Teknik Perminyakan', $prodi[$kampus['Institut Teknologi Bandung']]);

        // Diisi ulang tidak membuat data kembar.
        $jumlah = DB::table('program_studi')->count();
        $this->seed(PerguruanTinggiSeeder::class);
        $this->assertSame($jumlah, DB::table('program_studi')->count());

        $this->sebagai('admin@contoh.id');
        $this->getJson('/api/v1/prodi?q=sriwijaya')->assertJsonPath('meta.total', $prodi[$kampus['Universitas Sriwijaya']]->count());
    }

    public function test_bobot_tiap_kelompok_harus_50(): void
    {
        $this->sebagai('admin@contoh.id');
        $k = fn (string $kelompok, int $bobot) => ['kelompok' => $kelompok, 'nama' => 'A', 'bobot' => $bobot];
        foreach ([[$k('presentasi', 60), $k('materi', 40)], [$k('presentasi', 100)], [$k('lain', 50), $k('materi', 50)]] as $salah) {
            $this->putJson('/api/v1/kriteria', ['kriteria' => $salah])->assertStatus(422)->assertJsonStructure(['errors' => ['total']]);
        }
        $this->putJson('/api/v1/kriteria', ['kriteria' => [$k('materi', 50), $k('presentasi', 50)]])
            ->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.kelompok', 'presentasi');
        // Nilai yang sudah final memakai salinan bobot lama.
        $p = $this->peserta('yoga@contoh.id');
        $this->getJson("/api/v1/peserta/{$p->id}/penilaian")->assertJsonCount(7, 'data.detail');
    }
}
