<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PendaftaranTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function daftar(array $ganti = [], string $isi = "%PDF-1.4\n%%EOF\n")
    {
        $path = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($path, $isi);

        return $this->post('/api/v1/pendaftaran', [
            'nama' => 'Calon Peserta', 'email' => 'Calon@Kampus.id', 'telepon' => '081234567890', 'nim' => '0000230001', 'jenis' => 'KP',
            'prodi_id' => 1, 'periode_id' => 3, 'password' => 'rahasia123', 'password_konfirmasi' => 'rahasia123',
            'surat' => new UploadedFile($path, 'surat.pdf', null, null, true), ...$ganti,
        ], ['Accept' => 'application/json', 'Referer' => 'http://localhost']);
    }

    public function test_formulir_publik_memeriksa_isian(): void
    {
        $periode = $this->getJson('/api/v1/pendaftaran/pilihan')->assertOk()->json('data.periode.*.id');
        $this->assertSame([2, 3], $periode);
        $this->daftar(['nama' => '', 'telepon' => 'abc', 'password' => 'pendek', 'surat' => ''])->assertStatus(422)
            ->assertJsonStructure(['errors' => ['nama', 'telepon', 'password', 'password_konfirmasi', 'surat']]);
        $this->daftar([], '<?php echo 1;')->assertStatus(422)->assertJsonPath('errors.surat', 'Tipe berkas harus PDF, JPG, atau PNG.');
        $this->daftar(['email' => 'peserta@contoh.id', 'nim' => '0000221001'])->assertStatus(422)->assertJsonStructure(['errors' => ['email', 'nim']]);
        $this->daftar(['periode_id' => 1])->assertStatus(422)->assertJsonPath('errors.periode_id', 'Periode ini sudah selesai.');
        $this->assertDatabaseMissing('users', ['email' => 'calon@kampus.id']);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_langsung_masuk_sebagai_peserta_tanpa_persetujuan(): void
    {
        $id = $this->daftar(['role' => 'admin'])->assertCreated()->assertJsonPath('data.role', 'peserta')
            ->assertJsonPath('data.wajib_ganti_password', false)->json('data.peserta_id');
        $this->assertAuthenticatedAs(User::where('email', 'calon@kampus.id')->first(), 'web');
        $this->getJson("/api/v1/peserta/$id/dokumen")->assertOk()->assertJsonPath('data.0.jenis', 'surat_pengantar')
            ->assertJsonPath('data.0.status', 'diunggah')->assertJsonPath('data.0.file.nama_file', '20261222-070500_Calon-Peserta_surat.pdf');
        $this->postJson('/api/v1/absensi/check-in')->assertStatus(422)->assertJsonPath('message', 'Anda belum punya lokasi penugasan. Hubungi Admin.');

        $this->sebagai('admin@contoh.id');
        $this->getJson('/api/v1/notifikasi')->assertJsonPath('data.0.judul', 'Peserta baru mendaftar')->assertJsonPath('data.0.tautan', "/peserta/$id?tab=penempatan");
        $this->assertContains('Calon Peserta', $this->getJson('/api/v1/dashboard')->json('data.belum_ditempatkan.*.nama'));

        $this->app['auth']->forgetGuards();
        $this->withHeader('Referer', 'http://localhost')->postJson('/api/v1/auth/login', ['email' => 'calon@kampus.id', 'password' => 'rahasia123'])->assertOk();
        $this->daftar()->assertStatus(422)->assertJsonStructure(['errors' => ['email', 'nim']]);
    }
}
