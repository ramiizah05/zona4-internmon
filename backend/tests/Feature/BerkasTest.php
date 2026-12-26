<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class BerkasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    /** Berkas sungguhan, bukan UploadedFile::fake(), supaya tipe dibaca dari isinya seperti di server. */
    private function berkas(string $nama, string $isi): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($path, $isi);

        return new UploadedFile($path, $nama, null, null, true);
    }

    private function pdf(string $nama = 'laporan.pdf', int $kb = 0): UploadedFile
    {
        return $this->berkas($nama, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n".str_repeat(' ', $kb * 1024));
    }

    private function unggah(UploadedFile $f)
    {
        return $this->post('/api/v1/files', ['file' => $f], ['Accept' => 'application/json']);
    }

    public function test_hanya_tipe_yang_diizinkan_maksimal_20_mb(): void
    {
        $this->sebagai('peserta@contoh.id');
        $this->unggah($this->pdf())->assertCreated()->assertJsonStructure(['data' => ['id', 'nama_file', 'ukuran', 'mime']]);
        $this->unggah($this->berkas('jahat.php', '<?php echo 1;'))->assertStatus(422)->assertJsonStructure(['errors' => ['file']]);
        // Isi PHP yang diberi nama .pdf tetap ditolak.
        $this->unggah($this->berkas('samaran.pdf', '<?php echo 1;'))->assertStatus(422);
        // Isi PDF dengan nama .html juga ditolak.
        $this->unggah($this->pdf('halaman.html'))->assertStatus(422);
        $this->unggah($this->pdf('besar.pdf', 20481))->assertStatus(422)->assertJsonPath('errors.file', 'Ukuran berkas lebih dari 20 MB.');
        $this->assertCount(1, Storage::disk('local')->allFiles('berkas'));
    }

    public function test_berkas_hanya_bisa_diambil_yang_berhak(): void
    {
        $andi = $this->peserta('peserta@contoh.id');
        $this->sebagai('peserta@contoh.id');
        $id = $this->unggah($this->pdf())->json('data.id');
        $this->postJson("/api/v1/peserta/{$andi->id}/dokumen", ['jenis' => 'laporan_akhir', 'file_id' => $id])->assertCreated()->assertJsonPath('data.status', 'diunggah');
        $this->get("/api/v1/files/$id")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertDownload('20261222-070500_Andi-Pratama_laporan.pdf');

        foreach (['dewi@contoh.id' => 403, 'pembimbing@contoh.id' => 200, 'admin@contoh.id' => 200] as $email => $status) {
            $this->sebagai($email);
            $this->get("/api/v1/files/$id")->assertStatus($status);
        }

        // Berkas orang lain tidak bisa dilampirkan ke dokumen atau jurnal sendiri.
        $dewi = $this->peserta('dewi@contoh.id');
        $this->sebagai('dewi@contoh.id');
        $this->postJson("/api/v1/peserta/{$dewi->id}/dokumen", ['jenis' => 'proposal', 'file_id' => $id])->assertStatus(422);
        $this->postJson('/api/v1/jurnal', ['tanggal' => self::HARI_INI, 'kegiatan' => [], 'lampiran' => [$id]])->assertStatus(403);
    }

    public function test_lampiran_jurnal_tertutup_untuk_admin(): void
    {
        $this->sebagai('peserta@contoh.id');
        $id = $this->unggah($this->pdf('grafik.pdf'))->json('data.id');
        $this->postJson('/api/v1/jurnal', ['tanggal' => self::HARI_INI, 'kegiatan' => [], 'lampiran' => [$id]])->assertCreated()->assertJsonPath('data.lampiran.0.nama_file', '20261222-070500_Andi-Pratama_grafik.pdf');
        $this->sebagai('admin@contoh.id');
        $this->get("/api/v1/files/$id")->assertStatus(403);
        $this->sebagai('pembimbing@contoh.id');
        $this->get("/api/v1/files/$id")->assertOk();
    }

    private function pptx(string $isi = 'ppt/presentation.xml'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'uji');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString($isi, '<p/>');
        $zip->close();

        return new UploadedFile($path, 'sidang.pptx', null, null, true);
    }

    private function png(string $nama = 'kegiatan.png'): UploadedFile
    {
        ob_start();
        imagepng(imagecreatetruecolor(80, 80));

        return $this->berkas($nama, ob_get_clean());
    }

    public function test_ppt_dan_foto_diperiksa_isinya_dan_jenisnya(): void
    {
        $andi = $this->peserta('peserta@contoh.id');
        $this->sebagai('peserta@contoh.id');
        $this->unggah($this->berkas('palsu.pptx', 'bukan zip'))->assertStatus(422);
        $this->unggah($this->pptx('word/document.xml'))->assertStatus(422);
        $this->unggah($this->berkas('palsu.ppt', '<?php echo 1;'))->assertStatus(422);
        $this->unggah($this->berkas('lama.ppt', "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1isi"))->assertCreated()->assertJsonPath('data.mime', 'application/vnd.ms-powerpoint');
        $ppt = $this->unggah($this->pptx())->assertCreated()->json('data.id');
        $url = "/api/v1/peserta/{$andi->id}/dokumen";
        $this->postJson($url, ['jenis' => 'foto', 'file_id' => $ppt])->assertStatus(422)->assertJsonPath('errors.file_id', 'Untuk jenis ini berkasnya harus JPG, PNG.');
        $this->postJson($url, ['jenis' => 'presentasi', 'file_id' => $ppt])->assertCreated();
    }

    public function test_unggahan_admin_memakai_nama_peserta(): void
    {
        $andi = $this->peserta('peserta@contoh.id');
        $this->sebagai('admin@contoh.id');
        $id = $this->unggah($this->pdf('nilai_akhir_v2.pdf'))->json('data.id');
        $this->postJson("/api/v1/peserta/{$andi->id}/dokumen", ['jenis' => 'lainnya', 'file_id' => $id])->assertCreated();
        $this->assertDatabaseHas('files', ['id' => $id, 'nama_file' => '20261222-070500_Andi-Pratama_nilai_akhir_v2.pdf']);
    }

    public function test_tutup_arsip_dan_paket_zip_setelah_syarat_lengkap(): void
    {
        $andi = $this->peserta('peserta@contoh.id');
        $paket = "/api/v1/peserta/{$andi->id}/paket";
        $this->sebagai('admin@contoh.id');
        $this->postJson("/api/v1/peserta/{$andi->id}/tutup")->assertStatus(422);
        $this->getJson($paket)->assertStatus(422);
        $andi->jurnal()->update(['status' => 'disetujui']);
        $andi->izin()->update(['status' => 'ditolak']);
        $this->sebagai('pembimbing@contoh.id');
        $skor = array_fill_keys(range(1, 7), 80);
        $this->postJson("/api/v1/peserta/{$andi->id}/penilaian/finalisasi", ['skor' => $skor])->assertStatus(422)->assertJsonPath('errors.judul', 'Judul KP/TA wajib diisi.');
        $this->postJson("/api/v1/peserta/{$andi->id}/penilaian/finalisasi", ['skor' => $skor, 'judul' => 'Uji'])->assertOk();

        $berkas = ['laporan_akhir' => $this->pdf(), 'presentasi' => $this->pptx(), 'foto' => $this->png()];
        foreach ($berkas as $jenis => $f) {
            $this->sebagai('peserta@contoh.id');
            $id = $this->postJson("/api/v1/peserta/{$andi->id}/dokumen", ['jenis' => $jenis, 'file_id' => $this->unggah($f)->json('data.id')])->json('data.id');
            $this->sebagai('admin@contoh.id');
            $this->postJson("/api/v1/peserta/{$andi->id}/tutup")->assertStatus(422);
            $this->postJson("/api/v1/dokumen/$id/keputusan", ['status' => 'ditolak'])->assertStatus(422);
            $this->postJson("/api/v1/dokumen/$id/keputusan", ['status' => 'diverifikasi'])->assertOk();
        }
        $this->postJson("/api/v1/peserta/{$andi->id}/arsip")->assertStatus(422);
        $this->postJson("/api/v1/peserta/{$andi->id}/tutup")->assertOk()->assertJsonPath('data.status', 'selesai');
        $this->postJson("/api/v1/peserta/{$andi->id}/arsip")->assertOk()->assertJsonPath('data.status', 'diarsipkan');

        // Peserta yang selesai hanya bisa membaca, dan bisa mengunduh paketnya.
        foreach (['dewi@contoh.id' => 403, 'pembimbing@contoh.id' => 200, 'peserta@contoh.id' => 200] as $email => $status) {
            $this->sebagai($email);
            $r = $this->getJson($paket)->assertStatus($status);
        }
        $r->assertDownload('Berkas magang Andi Pratama.zip');
        $zip = new ZipArchive;
        $zip->open($r->baseResponse->getFile()->getPathname());
        $isi = array_map(fn ($i) => $zip->getNameIndex($i), range(0, $zip->count() - 1));
        sort($isi);
        $this->assertSame([
            'Foto/20261222-070500_Andi-Pratama_kegiatan.png', 'Laporan/20261222-070500_Andi-Pratama_laporan.pdf',
            'Nilai/Formulir penilaian Andi Pratama.pdf', 'PPT/20261222-070500_Andi-Pratama_sidang.pptx',
        ], $isi);
        $this->assertStringStartsWith('%PDF', $zip->getFromName('Nilai/Formulir penilaian Andi Pratama.pdf'));
        $zip->close();
        unlink($r->baseResponse->getFile()->getPathname());
        $this->getJson('/api/v1/jurnal')->assertOk();
        $this->postJson('/api/v1/absensi/check-in')->assertStatus(422);
    }
}
