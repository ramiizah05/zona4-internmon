<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    private const RENTANG = 'dari=2026-08-01&sampai=2026-12-22';

    private function url(string $jenis, string $format): string
    {
        return "/api/v1/laporan/export?jenis=$jenis&format=$format&".self::RENTANG;
    }

    private function buka(string $isi)
    {
        $f = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($f, $isi);
        $lembar = IOFactory::createReader('Xlsx')->load($f)->getActiveSheet();
        unlink($f);

        return $lembar;
    }

    public function test_pdf_dan_excel_untuk_semua_jenis(): void
    {
        $this->sebagai('admin@contoh.id');
        foreach (['peserta', 'kehadiran', 'nilai'] as $jenis) {
            $pdf = $this->get($this->url($jenis, 'pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $pdf->streamedContent(), $jenis);
            $xlsx = $this->get($this->url($jenis, 'xlsx'))->assertOk()->assertDownload("rekap-{$jenis}_2026-08-01_2026-12-22.xlsx");
            $lembar = $this->buka($xlsx->streamedContent());
            $this->assertSame('PT Pertamina Hulu Rokan Regional 1 Zona 4 Prabumulih', $lembar->getCell('A1')->getValue());
            $this->assertSame('Nama', $lembar->getCell('A6')->getValue());
            $this->assertTrue($lembar->getStyle('A6')->getFont()->getBold());
            $this->assertNotEmpty($lembar->getCell('A7')->getValue(), $jenis);
        }
        $this->getJson('/api/v1/laporan/export?jenis=peserta&format=csv&'.self::RENTANG)->assertStatus(422);
        $this->getJson('/api/v1/laporan/export?format=pdf&dari=2026-12-02&sampai=2026-12-01')->assertStatus(422)
            ->assertJsonPath('errors.sampai', 'Tidak boleh sebelum tanggal awal.');
    }

    public function test_nama_yang_mirip_rumus_tetap_teks_di_excel(): void
    {
        User::where('email', 'peserta@contoh.id')->update(['nama' => '=1+1']);
        $this->sebagai('admin@contoh.id');
        $lembar = $this->buka($this->get($this->url('peserta', 'xlsx'))->streamedContent());
        $sel = collect(range(7, $lembar->getHighestRow()))->map(fn ($r) => $lembar->getCell("A$r"))->first(fn ($c) => $c->getValue() === '=1+1');
        $this->assertNotNull($sel);
        $this->assertSame(DataType::TYPE_STRING, $sel->getDataType());
        // NIM yang diawali nol tidak berubah menjadi angka.
        $this->assertStringStartsWith('0000', $lembar->getCell('B7')->getValue());
    }

    public function test_pembimbing_hanya_mengekspor_bimbingannya(): void
    {
        $this->sebagai('pembimbing@contoh.id');
        $nama = array_column($this->getJson('/api/v1/rekap?jenis=peserta')->json('data'), 'nama');
        $this->assertNotContains('Rizky Ramadhan', $nama);
        $this->sebagai('peserta@contoh.id');
        $this->getJson($this->url('peserta', 'pdf'))->assertStatus(403);
    }

    public function test_ekspor_besar_lewat_antrean(): void
    {
        Storage::fake('local');
        config(['internmon.batas_antrean' => 1]);
        $this->sebagai('admin@contoh.id');
        $id = $this->get($this->url('peserta', 'xlsx'))->assertStatus(202)->assertJsonPath('data.status', 'diproses')->json('data.id');
        $this->getJson("/api/v1/laporan/ekspor/$id")->assertOk()->assertJsonPath('data.status', 'selesai');
        $this->get("/api/v1/laporan/ekspor/$id/unduh")->assertOk()->assertDownload('rekap-peserta_2026-08-01_2026-12-22.xlsx');
        $this->sebagai('pembimbing@contoh.id');
        $this->getJson("/api/v1/laporan/ekspor/$id")->assertStatus(403);
        $this->get("/api/v1/laporan/ekspor/$id/unduh")->assertStatus(403);
    }
}
