<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerintahTest extends TestCase
{
    public function test_pengingat_harian_tidak_ganda(): void
    {
        $sebelum = Notifikasi::count();
        $this->artisan('pengingat:harian')->assertSuccessful();
        $sesudah = Notifikasi::count();
        // Putri belum ditempatkan, Andi punya milestone yang jatuh tempo tiga hari lagi atau tidak sama sekali.
        $this->artisan('pengingat:harian')->assertSuccessful();
        $this->assertSame($sesudah, Notifikasi::count());
        $this->assertGreaterThanOrEqual($sebelum, $sesudah);
    }

    public function test_pengingat_milestone_dan_jurnal_kosong(): void
    {
        $andi = $this->peserta('peserta@contoh.id');
        $andi->milestone()->first()->update(['target_tanggal' => '2026-12-25', 'progress' => 10]);
        $andi->jurnal()->where('tanggal', '>=', '2026-12-18')->get()->each->delete();
        $this->artisan('pengingat:harian')->assertSuccessful();
        foreach (['Milestone mendekati tenggat', 'Jurnal belum diisi'] as $judul) {
            $this->assertDatabaseHas('notifications', ['user_id' => $andi->user_id, 'judul' => $judul]);
            $this->assertDatabaseHas('notifications', ['user_id' => User::where('email', 'pembimbing@contoh.id')->value('id'), 'judul' => $judul]);
        }
    }

    public function test_cadangan_bisa_dipulihkan(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('berkas/contoh.pdf', '%PDF-1.4');
        $folder = storage_path('framework/testing/cadangan');
        File::deleteDirectory($folder);
        config(['internmon.folder_cadangan' => $folder]);

        $this->artisan('cadangan:buat')->assertSuccessful();
        $zip = File::glob("$folder/zona4_*.zip")[0];
        $this->assertSame([], File::glob("$folder/*.sql"));

        $this->artisan('cadangan:pulihkan', ['arsip' => $zip, '--database' => 'zona4_pulih'])->assertSuccessful();
        foreach (['users' => 12, 'peserta' => 8, 'jurnal' => DB::table('jurnal')->count()] as $tabel => $jumlah) {
            $this->assertSame($jumlah, (int) DB::selectOne("select count(*) n from zona4_pulih.$tabel")->n, $tabel);
        }
        File::deleteDirectory($folder);
    }

    public function test_anonimkan_hanya_bila_diminta_dan_melewati_batas(): void
    {
        $lina = $this->peserta('lina@contoh.id');
        $this->artisan('peserta:anonimkan', ['--jalankan' => true])->assertSuccessful();
        $this->assertSame('Lina Marlina', $lina->user->fresh()->nama, 'belum dua tahun');

        $lina->update(['selesai_pada' => '2024-01-01 10:00:00']);
        $this->artisan('peserta:anonimkan')->assertSuccessful();
        $this->assertSame('Lina Marlina', $lina->user->fresh()->nama, 'tanpa --jalankan tidak mengubah apa pun');

        $this->artisan('peserta:anonimkan', ['--jalankan' => true])->assertSuccessful();
        $u = $lina->user->fresh();
        $this->assertSame("Peserta anonim {$lina->id}", $u->nama);
        $this->assertFalse($u->aktif);
        $this->assertDatabaseMissing('feedback', ['peserta_id' => $lina->id]);
        $this->assertSame('-', DB::table('kegiatan')->whereIn('jurnal_id', $lina->jurnal()->pluck('id'))->value('uraian'));
    }
}
