<?php

namespace Database\Seeders;

use App\Models\KriteriaPenilaian;
use App\Support\Aturan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/** Data contoh untuk demo, tanggalnya mengikuti hari ini. Semua nama dan angka rekaan. */
class DemoSeeder extends Seeder
{
    public const SANDI = 'demo1234';

    private const LIBUR = ['2026-12-25' => 'Hari Raya Natal', '2027-01-01' => 'Tahun Baru Masehi'];

    private const KEGIATAN = [
        ['Orientasi unit kerja dan pengenalan prosedur keselamatan', 'Membaca dokumen prosedur kerja unit'],
        ['Mengumpulkan data pemakaian peralatan bulan lalu', 'Merapikan data ke lembar kerja'],
        ['Mengikuti rapat koordinasi mingguan', 'Menyusun daftar kebutuhan data laporan'],
        ['Menganalisis data hasil pengamatan', 'Membuat grafik ringkasan mingguan'],
        ['Menulis draf bab metodologi', 'Diskusi hasil sementara dengan pembimbing'],
    ];

    private array $nama = [];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Data contoh tidak boleh diisi di server produksi.');
        }
        if (DB::table('users')->exists()) {
            $this->command?->info('Database sudah berisi data; data contoh tidak diisi ulang.');

            return;
        }
        DB::transaction(fn () => $this->isi());
    }

    private function iso(string $tanggal, string $jam): string
    {
        return "$tanggal $jam:00";
    }

    private function tambah(string $tabel, array $baris): int
    {
        return DB::table($tabel)->insertGetId($baris);
    }

    private function isi(): void
    {
        $hari = Aturan::hariIni();
        $senin = Aturan::seninDari($hari);
        $mulai = Aturan::tambahHari($senin, -21);
        $sandi = Hash::make(self::SANDI);

        $pengguna = [
            [1, 'Rina Kartika', 'admin@contoh.id', 'admin'], [2, 'Budi Santoso', 'pembimbing@contoh.id', 'pembimbing'],
            [3, 'Sari Wulandari', 'sari@contoh.id', 'pembimbing'],
            [5, 'Andi Pratama', 'peserta@contoh.id', 'peserta'], [6, 'Dewi Lestari', 'dewi@contoh.id', 'peserta'],
            [7, 'Fajar Nugroho', 'fajar@contoh.id', 'peserta'], [8, 'Maya Anggraini', 'maya@contoh.id', 'peserta'],
            [9, 'Rizky Ramadhan', 'rizky@contoh.id', 'peserta'], [10, 'Putri Handayani', 'putri@contoh.id', 'peserta'],
            [11, 'Yoga Saputra', 'yoga@contoh.id', 'peserta'], [12, 'Lina Marlina', 'lina@contoh.id', 'peserta'],
            [13, 'Agus Setiawan', 'nonaktif@contoh.id', 'pembimbing'],
        ];
        foreach ($pengguna as [$id, $nama, $email, $role]) {
            $this->nama[$id] = $nama;
            DB::table('users')->insert([
                'id' => $id, 'nama' => $nama, 'email' => $email, 'role' => $role, 'password' => $sandi,
                'aktif' => $id !== 13, 'wajib_ganti_password' => $id === 10, 'telepon' => '', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach ([1 => 'Universitas Contoh Nusantara', 2 => 'Politeknik Contoh Mandiri', 3 => 'Institut Contoh Teknologi'] as $id => $nama) {
            DB::table('universitas')->insert(compact('id', 'nama'));
        }
        foreach ([[1, 'Teknik Informatika', 1], [2, 'Teknik Perminyakan', 1], [3, 'Teknik Mesin', 2], [4, 'Sistem Informasi', 3]] as [$id, $nama, $universitas_id]) {
            DB::table('program_studi')->insert(compact('id', 'nama', 'universitas_id'));
        }
        PerguruanTinggiSeeder::isi();
        foreach (DatabaseSeeder::LOKASI as $i => $lokasi) {
            DB::table('unit_kerja')->insertOrIgnore(['id' => $i + 1, ...$lokasi]);
        }
        // Budi di Prabumulih; Sari dan Agus di Limau. Lokasi peserta mengikuti pembimbingnya.
        DB::table('users')->where('id', 2)->update(['unit_kerja_id' => 1]);
        DB::table('users')->whereIn('id', [3, 13])->update(['unit_kerja_id' => 2]);
        $periode = [
            1 => ['Gelombang sebelumnya', Aturan::tambahHari($senin, -126), Aturan::tambahHari($senin, -66)],
            2 => ['Gelombang berjalan', $mulai, Aturan::tambahHari($mulai, 60)],
            3 => ['Gelombang berikutnya', Aturan::tambahHari($mulai, 70), Aturan::tambahHari($mulai, 130)],
        ];
        foreach ($periode as $id => [$nama, $tanggal_mulai, $tanggal_selesai]) {
            DB::table('periode')->insert(compact('id', 'nama', 'tanggal_mulai', 'tanggal_selesai'));
        }
        foreach (self::LIBUR as $tanggal => $nama) {
            DB::table('hari_libur')->insert(compact('tanggal', 'nama'));
        }
        foreach (KriteriaPenilaian::FORMULIR as $i => $k) {
            DB::table('kriteria_penilaian')->insert(['id' => $i + 1, ...$k]);
        }

        // id, user, nim, prodi, periode, jenis, status
        $peserta = [
            [1, 5, '0000221001', 1, 2, 'KP', 'aktif'], [2, 6, '0000221002', 2, 2, 'TA', 'aktif'], [3, 7, '0000221003', 3, 2, 'KP', 'aktif'],
            [4, 8, '0000221004', 4, 2, 'KP', 'aktif'], [5, 9, '0000221005', 1, 2, 'TA', 'aktif'], [6, 10, '0000221006', 4, 2, 'KP', 'aktif'],
            [7, 11, '0000211007', 3, 1, 'KP', 'selesai'], [8, 12, '0000211008', 2, 1, 'TA', 'diarsipkan'],
        ];
        foreach ($peserta as [$id, $user_id, $nim, $prodi_id, $periode_id, $jenis, $status]) {
            $selesai_pada = $status === 'aktif' ? null : $this->iso($periode[1][2], '15:00');
            DB::table('peserta')->insert(compact('id', 'user_id', 'nim', 'prodi_id', 'periode_id', 'jenis', 'status', 'selesai_pada'));
        }
        // peserta, lokasi, pembimbing utama, pendamping
        foreach ([[1, 1, 2, 3], [2, 1, 2, null], [3, 2, 3, 2], [4, 1, 2, null], [5, 2, 3, null], [7, 1, 2, null], [8, 2, 3, null]] as [$pid, $unit, $pb, $pendamping]) {
            $pr = $periode[$peserta[$pid - 1][4]];
            $tid = $this->tambah('penempatan', [
                'peserta_id' => $pid, 'unit_kerja_id' => $unit, 'pembimbing_id' => $pb,
                'mulai' => $pr[1], 'selesai' => $pr[2],
            ]);
            if ($pendamping) {
                DB::table('penempatan_pendamping')->insert(['penempatan_id' => $tid, 'user_id' => $pendamping]);
            }
        }

        $libur = array_fill_keys(array_keys(self::LIBUR), true);
        $kerja = array_values(array_filter(Aturan::rentangTanggal($mulai, Aturan::tambahHari($hari, -1)), fn ($t) => Aturan::hariKerja($t, $libur)));
        $aktif = [
            ['p' => 1, 'pb' => 2, 'lewati' => [], 'telat' => [4, 9]], ['p' => 2, 'pb' => 2, 'lewati' => [6], 'telat' => [2]],
            ['p' => 3, 'pb' => 3, 'lewati' => [], 'telat' => [1, 5, 8, 11]], ['p' => 4, 'pb' => 2, 'lewati' => [3, 10], 'telat' => []],
            ['p' => 5, 'pb' => 3, 'lewati' => [], 'telat' => [7]],
        ];
        foreach ($aktif as ['p' => $p, 'pb' => $pb, 'lewati' => $lewati, 'telat' => $telat]) {
            $m1 = $this->milestone($p, 'Orientasi dan pengumpulan data', Aturan::tambahHari($mulai, 11), 100);
            $m2 = $this->milestone($p, 'Analisis data', Aturan::tambahHari($senin, $p === 1 ? 4 : 11), 40 + $p * 5);
            $this->milestone($p, 'Draf laporan akhir', Aturan::tambahHari($mulai, 53), $p === 5 ? 10 : 0);
            foreach ($kerja as $i => $t) {
                if (in_array($i, $lewati, true)) {
                    continue;
                }
                $masuk = in_array($i, $telat, true) ? '07:'.(22 + $p * 4) : '06:'.(50 + (($i + $p) % 9));
                $this->absen($p, $t, $masuk, $p === 2 && $i === 8 ? null : '16:0'.(($i + $p) % 9));
                $dariAkhir = count($kerja) - 1 - $i;
                [$status, $catatan] = ['disetujui', ''];
                if ($dariAkhir === 0) {
                    $status = $p === 4 ? 'draft' : 'diajukan';
                }
                if ($dariAkhir === 1 && $p === 2) {
                    $status = 'diajukan';
                }
                if ($dariAkhir === 1 && $p === 1) {
                    [$status, $catatan] = ['perlu_revisi', 'Tolong jelaskan sumber data yang dianalisis dan lampirkan grafiknya.'];
                }
                $this->jurnal($p, $t, $status, $pb, $i < 10 ? $m1 : $m2, $i, $catatan);
            }
        }

        $izin = function (int $pid, string $jenis, string $t, string $alasan, string $status, ?int $oleh) use ($hari) {
            $this->tambah('izin', [
                'peserta_id' => $pid, 'jenis' => $jenis, 'mulai' => $t, 'selesai' => $t, 'alasan' => $alasan, 'status' => $status,
                'catatan' => '', 'diputuskan_oleh' => $oleh, 'dibuat_at' => $this->iso(min($t, $hari), '06:30'),
            ]);
        };
        if (isset($kerja[6])) {
            $izin(2, 'sakit', $kerja[6], 'Demam, surat dokter menyusul.', 'diterima', 2);
        }
        if (isset($kerja[3])) {
            $izin(4, 'izin', $kerja[3], 'Mengurus administrasi di kampus.', 'diterima', 2);
        }
        $besok = Aturan::tambahHari($hari, 2);
        while (! Aturan::hariKerja($besok, $libur)) {
            $besok = Aturan::tambahHari($besok, 1);
        }
        $izin(1, 'izin', $besok, 'Bimbingan dengan dosen di kampus.', 'diajukan', null);
        $izin(4, 'izin', $besok, 'Mengikuti ujian susulan.', 'diajukan', null);

        foreach ([
            [7, 2, 'Jadwal perawatan perangkat jaringan kantor', [86, 88, 82, 85, 84, 87, 85]],
            [8, 3, 'Basis data inventaris perangkat ICT', [78, 80, 76, 80, 75, 79, 78]],
        ] as [$p, $pb, $judul, $skor]) {
            [, $dari, $sampai] = $periode[1];
            $kerjaLalu = array_values(array_filter(Aturan::rentangTanggal($dari, $sampai), fn ($t) => ! in_array(Aturan::hariKe($t), [0, 6], true)));
            foreach ($kerjaLalu as $i => $t) {
                $this->absen($p, $t, $i % 11 === 5 ? '07:35' : '06:54', '16:03');
                $this->jurnal($p, $t, 'disetujui', $pb, null, $i, '');
            }
            $detail = array_map(fn ($i, $k) => ['kriteria_id' => $i + 1, ...$k, 'skor' => $skor[$i]], array_keys(KriteriaPenilaian::FORMULIR), KriteriaPenilaian::FORMULIR);
            $nid = $this->tambah('penilaian', [
                'peserta_id' => $p, 'pembimbing_id' => $pb, 'status' => 'difinalisasi', 'judul' => $judul,
                'difinalisasi_at' => $this->iso($sampai, '15:00'), 'nilai_akhir' => Aturan::nilaiAkhir($detail),
            ]);
            DB::table('penilaian_detail')->insert(array_map(fn ($d) => [...$d, 'penilaian_id' => $nid], $detail));
            $this->tambah('feedback', [
                'peserta_id' => $p, 'penulis_id' => $pb, 'dibuat_at' => $this->iso($sampai, '15:05'),
                'isi' => 'Pekerjaan rapi dan tepat waktu. Pertahankan kebiasaan mencatat sumber data.',
            ]);
            $this->milestone($p, 'Laporan akhir', $sampai, 100);
        }

        $kemarin = Aturan::tambahHari($hari, -1);
        DB::table('notifications')->insert([
            ['user_id' => 5, 'judul' => 'Jurnal perlu revisi', 'isi' => 'Pembimbing meminta perbaikan pada jurnal terakhir yang divalidasi.', 'tautan' => '/jurnal', 'dibuat_at' => $this->iso($kemarin, '16:45')],
            ['user_id' => 2, 'judul' => 'Izin diajukan', 'isi' => 'Andi Pratama mengajukan izin.', 'tautan' => '/persetujuan-izin', 'dibuat_at' => $this->iso($hari, '06:30')],
        ]);
    }

    private function milestone(int $pid, string $judul, string $target, int $progress): int
    {
        return $this->tambah('milestone', ['peserta_id' => $pid, 'judul' => $judul, 'target_tanggal' => $target, 'progress' => $progress]);
    }

    private function absen(int $pid, string $tanggal, string $masuk, ?string $keluar): void
    {
        DB::table('absensi')->insert([
            'peserta_id' => $pid, 'tanggal' => $tanggal, 'check_in' => $masuk, 'check_out' => $keluar, 'status' => Aturan::statusCheckIn($masuk),
        ]);
    }

    private function jurnal(int $pid, string $tanggal, string $status, int $validator, ?int $milestone, int $variasi, string $catatan): void
    {
        [$a, $b] = self::KEGIATAN[$variasi % count(self::KEGIATAN)];
        $diputuskan = in_array($status, ['disetujui', 'perlu_revisi'], true);
        $riwayat = [];
        if ($status !== 'draft') {
            $riwayat[] = ['status' => 'diajukan', 'at' => Aturan::iso($this->iso($tanggal, '16:10')), 'oleh' => 'Peserta', 'catatan' => ''];
        }
        if ($diputuskan) {
            $riwayat[] = ['status' => $status, 'at' => Aturan::iso($this->iso($tanggal, '16:45')), 'oleh' => $this->nama[$validator], 'catatan' => $catatan];
        }
        $id = $this->tambah('jurnal', [
            'peserta_id' => $pid, 'tanggal' => $tanggal, 'status' => $status, 'catatan_pembimbing' => $catatan,
            'validator_id' => $diputuskan ? $validator : null,
            'divalidasi_at' => $status === 'disetujui' ? $this->iso($tanggal, '16:45') : null,
            'jumlah_revisi' => $status === 'perlu_revisi' ? 1 : 0, 'riwayat' => json_encode($riwayat),
        ]);
        DB::table('kegiatan')->insert([
            ['jurnal_id' => $id, 'milestone_id' => $milestone, 'uraian' => $a, 'jam_mulai' => '07:30', 'jam_selesai' => '11:30'],
            ['jurnal_id' => $id, 'milestone_id' => $milestone, 'uraian' => $b, 'jam_mulai' => '13:00', 'jam_selesai' => $variasi % 2 ? '15:30' : '16:00'],
        ]);
    }
}
