# Zona4 Internmon

Aplikasi web untuk memantau mahasiswa Kerja Praktik (KP) dan Tugas Akhir (TA) di ICT PT Pertamina Hulu Rokan Regional 1 Zona 4 Prabumulih, dari pendaftaran sampai penilaian dan laporan.

Status: **demo di satu laptop**, dengan data contoh. Baca [Sebelum dipakai dengan data asli](#sebelum-dipakai-dengan-data-asli) sebelum mengisi data sungguhan.

## Menjalankan

1. Klik dua kali `Jalankan.cmd`.
2. Tunggu sampai muncul tulisan hijau `Zona4 Internmon: http://localhost:8000`.
3. Buka <http://localhost:8000>.

Biarkan jendelanya terbuka selama aplikasi dipakai, dan tutup untuk berhenti. MySQL dinyalakan otomatis. Kalau muncul "Port 8000 sudah dipakai", aplikasinya sudah berjalan.

### Membuka dari HP lewat Wi-Fi

1. Tutup aplikasi kalau sedang berjalan, lalu klik dua kali `Jalankan-Wifi.cmd`.
2. Saat pertama kali, Windows meminta izin membuka firewall. Pilih **Yes**.
3. Sambungkan HP ke Wi-Fi yang sama, lalu buka alamat hijau yang muncul di jendela, misalnya `https://192.168.1.10:8000`.
4. Browser memperingatkan bahwa koneksi tidak pribadi, karena sertifikatnya dibuat sendiri oleh laptop ini. Pilih **Lanjutan**, lalu lanjutkan ke situs.
5. Untuk absen, izinkan akses lokasi saat browser memintanya.

- Alamatnya bisa berubah kalau laptop pindah jaringan. Jalankan ulang untuk melihat alamat yang baru. Peringatan sertifikat akan muncul sekali lagi.
- Semua orang di Wi-Fi yang sama bisa membuka aplikasi, dan password akun contoh mudah ditebak. Pakai Wi-Fi rumah atau hotspot sendiri.
- Kalau HP tetap tidak bisa membuka, Wi-Fi itu mungkin melarang perangkat saling terhubung, seperti di kantor atau kampus. Coba hotspot HP.

Untuk mencabut izin firewall, jalankan di PowerShell sebagai administrator: `Remove-NetFirewallRule -Name 'Zona4 Internmon 8000'`.

### Akun contoh

Password semua akun: `demo1234`

| Role | Email |
|---|---|
| Admin | `admin@contoh.id` |
| Pembimbing lapangan (Budi) | `pembimbing@contoh.id` |
| Pembimbing lapangan (Sari) | `sari@contoh.id` |
| Peserta KP/TA | `peserta@contoh.id` |

### Mengembalikan data contoh

Tutup aplikasinya, lalu jalankan perintah ini di folder proyek. **Semua isi database akan dihapus**, dan skrip meminta konfirmasi dulu.

```powershell
.\Jalankan.cmd -Reset
```

## Fitur per role

| Role | Yang bisa dilakukan |
|---|---|
| Mahasiswa (belum punya akun) | Mendaftar di `/daftar` dengan surat pengantar kampus; akunnya langsung aktif |
| Admin | Membuat akun peserta; mengelola peserta, penempatan, dokumen, lokasi penugasan, periode, master data, dan akun; menutup dan mengarsipkan program; melihat dashboard analitik |
| Pembimbing lapangan | Memvalidasi jurnal, memutuskan izin, mencatatkan dan mengoreksi absensi, mengubah masa magang, melihat riwayat aktivitas, memberi feedback, menilai |
| Peserta KP/TA | Check-in dan check-out, jurnal harian, progress, izin, dokumen, melihat nilai |

Admin dan pembimbing bisa mengekspor laporan ke PDF dan Excel. Semua role bisa memasang foto profil dan mengganti password di **Profil**.

### Alur utama

1. Admin membuat akun di **Periode → Buat akun peserta**, lalu memberikan email dan password awalnya ke peserta. Mahasiswa juga bisa mendaftar sendiri.
2. Admin memilih lokasi penugasan, pembimbing utama, dan pembimbing pendamping.
3. Peserta absen dan mengisi jurnal, lalu pembimbing memvalidasinya. Jurnal yang sudah disetujui terkunci. Jurnal di hari kerja tanpa absensi hanya bisa disimpan sebagai draft.
4. Pembimbing utama mengisi dan memfinalisasi nilai, lalu mencetak formulirnya.
5. Peserta mengunggah laporan akhir, PPT, dan foto kegiatan. Admin memverifikasi, lalu menutup program.
6. Laporan, foto, PPT, dan nilai bisa diunduh dalam satu `.zip`. Admin mengarsipkan pesertanya.

### Pembimbing dan penilaian

- Satu peserta punya satu pembimbing utama dan boleh punya sampai lima pendamping. Pendamping bisa melihat dan memvalidasi, tetapi hanya pembimbing utama yang memberi nilai. Kalau akun pembimbing utama nonaktif, pendamping aktif pertama yang menilai.
- Nilai tiap unsur 0–90. Unsur, bobot, dan bentuk cetaknya mengikuti `Formulir_Penilaian_PKL_PHR_Zona4.docx`.
- **Cetak formulir** bisa dipakai sebelum nilai diisi, untuk formulir kosong.
- **Cetak presensi** ada di Beranda peserta, detail peserta bimbingan, dan tab Penempatan milik admin.

### Rekap kehadiran

- Persentase = (hadir + terlambat) dibagi semua hari kerja yang sudah lewat, termasuk izin, sakit, alpa, dan hari tanpa check-out.
- Hari tanpa check-out baru dihitung hadir setelah pembimbing mengisi jam pulangnya lewat **Koreksi** di detail peserta bimbingan.
- Kalau peserta masuk tetapi tidak bisa check-in, misalnya HP mati atau dinas di luar area, pembimbing memakai **Catat absensi** pada hari alpa itu. Alasannya wajib diisi dan tersimpan di riwayat.
- Saat peserta pindah lokasi atau pembimbing, tanggal di penempatan tetap awal dan akhir magang, bukan tanggal pindah.

### Berkas

Nama berkas unggahan dibuat otomatis, misalnya `20261225-065159_Peserta-Demo_laporan-akhir.pdf`. Batasnya 20 MB per berkas; surat pengantar saat mendaftar dan foto profil 5 MB.

### Lokasi penugasan

Lokasi awal adalah tujuh field: PEP Prabumulih, PEP Limau, PEP Adera, PEP Pendopo, PEP Ramba, PHE Ogan Komering, dan PHE Raja Tempirai. Admin menambah lokasi di menu **Lokasi penugasan**, lalu mengatur lokasi tiap pembimbing di **Pengguna dan role**. Saat menempatkan peserta, hanya pembimbing di lokasi yang dipilih yang muncul. Kalau pembimbing pindah lokasi, peserta bimbingannya yang masih aktif ikut pindah.

Di kode dan database, lokasi penugasan masih bernama `unit_kerja`.

### Kampus dan program studi

Diisi manual oleh admin di menu **Master data**. Hanya mode demo yang sudah berisi 11 kampus beserta prodinya. Pendaftar hanya bisa memilih kampus dan prodi yang sudah ada.

### Area absensi

Check-in dan check-out hanya diterima dalam radius 200 meter dari titik lokasi penugasan peserta. Beranda peserta menampilkan peta area dan posisinya.

- Titik tiap lokasi diatur admin di menu **Lokasi penugasan**. Lokasi tanpa titik belum bisa dipakai absen. Di awal, baru PEP Prabumulih Field yang punya titik.
- Server menolak posisi yang akurasinya lebih buruk dari 200 meter, misalnya laptop tanpa GPS dan Wi-Fi.
- Posisi peserta hanya diperiksa, tidak disimpan. Posisi dikirim browser, jadi masih bisa dipalsukan dengan aplikasi GPS palsu.
- Browser hanya memberi lokasi di HTTPS atau `localhost`.
- Hanya gambar peta (OpenStreetMap) yang butuh internet. CSS, font, dan aset lain ikut di dalam aplikasi, jadi tetap jalan di server offline.
- Tanpa internet, absensi tetap berjalan selama posisi perangkat terbaca. HP dengan GPS bisa; laptop tanpa GPS biasanya butuh internet untuk membaca posisinya.

Untuk demo di luar area, buka DevTools Chrome (F12) → menu tiga titik → **More tools → Sensors**, lalu isi **Location** dengan koordinat lain.

## Teknologi

| Bagian | Isi |
|---|---|
| Backend | PHP 8.4, Laravel 13, Sanctum (sesi cookie), laravel-dompdf, Laravel Excel |
| Frontend | React 19, Vite 8, Tailwind CSS 4, Chart.js 4, Leaflet 1.9 |
| Database | MySQL 8.4 |

```text
backend/        API Laravel di /api/v1; juga menyajikan hasil build frontend
frontend/       Kode React; hasil build masuk ke backend/public/spa
alat/           Manifest Scoop untuk MySQL 8.4, serta sertifikat dan pintu HTTPS untuk mode Wi-Fi
jalankan.ps1    Menyalakan MySQL, antrean, penjadwal, dan server web
Jalankan.cmd    Pembuka jalankan.ps1 untuk diklik dua kali
Jalankan-Wifi.cmd  Sama, tetapi bisa dibuka dari perangkat lain di Wi-Fi yang sama
```

## Memasang di laptop lain

Untuk Windows dengan [Scoop](https://scoop.sh). Jalankan semua perintah di PowerShell, dari folder proyek.

1. Pasang programnya. MySQL memakai manifest di `alat/` supaya tetap di seri 8.4.

   ```powershell
   scoop install git
   scoop bucket add versions
   scoop install nodejs-lts php84 composer
   scoop install .\alat\mysql-lts.json
   ```

2. Buat berkas `%USERPROFILE%\scoop\apps\php84\current\cli\conf.d\zona4.ini`. Ganti `NAMA` dengan nama pengguna Windows.

   ```ini
   extension_dir = "C:\Users\NAMA\scoop\apps\php84\current\ext"
   extension = curl
   extension = fileinfo
   extension = gd
   extension = intl
   extension = mbstring
   extension = exif
   extension = openssl
   extension = pdo_mysql
   extension = sodium
   extension = zip
   zend_extension = opcache
   date.timezone = Asia/Jakarta
   memory_limit = 256M
   upload_max_filesize = 25M
   post_max_size = 30M
   ```

3. Di `%USERPROFILE%\scoop\persist\mysql-lts\my.ini`, tambahkan baris ini di bawah `[mysqld]`, lalu buka terminal baru.

   ```ini
   bind-address=127.0.0.1
   default-time-zone=+07:00
   character-set-server=utf8mb4
   ```

4. Nyalakan MySQL dengan `mysqld --console`. Di terminal lain, masuk dengan `mysql -u root`, lalu buat database dan penggunanya.

   ```sql
   CREATE DATABASE zona4 CHARACTER SET utf8mb4;
   CREATE USER 'zona4'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD';
   CREATE USER 'zona4'@'127.0.0.1' IDENTIFIED BY 'GANTI_PASSWORD';
   GRANT ALL ON zona4.* TO 'zona4'@'localhost', 'zona4'@'127.0.0.1';
   ```

5. Siapkan aplikasinya.

   ```powershell
   cd backend
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   cd ..\frontend
   npm ci
   cd ..
   ```

6. Isi `DB_PASSWORD` di `backend\.env`. Untuk memakai data contoh, ubah juga `AKUN_CONTOH=true`.
7. Klik dua kali `Jalankan.cmd`. Tabel dan tampilan dibuat otomatis saat pertama kali dijalankan.

## Pengembangan

Jalankan aplikasi seperti biasa, lalu nyalakan Vite supaya perubahan tampilan langsung terlihat di <http://localhost:5173>.

```powershell
cd frontend
npm run dev
```

Setelah selesai, jalankan `npm run build` supaya perubahan ikut tampil di port 8000.

### Tes

MySQL harus menyala. Tes memakai database terpisah, `zona4_test` dan `zona4_ui`, yang **isinya dihapus tiap kali tes dijalankan**. Di laptop baru, buat keduanya dulu dan beri akses ke pengguna `zona4` seperti pada langkah pemasangan.

| Perintah | Folder | Yang diuji |
|---|---|---|
| `php artisan test` | `backend` | API, hak akses, dan aturan data |
| `npm test` | `frontend` | Perhitungan di frontend |
| `npm run test:ui` | `frontend` | Alur lengkap di Chrome, ukuran laptop dan HP; jalankan `npm run build` dulu |

Rapikan kode PHP dengan `.\vendor\bin\pint` di folder `backend`.

## Pengaturan

| Pengaturan | Tempat | Nilai sekarang |
|---|---|---|
| Mode demo dan akun contoh | `AKUN_CONTOH` di `backend/.env` | `true` di laptop ini |
| Batas sesi tanpa aktivitas | `SESSION_LIFETIME` di `backend/.env` | 30 menit |
| Jam masuk dan toleransi | `backend/config/internmon.php` | 07:00, 15 menit |
| Radius absensi | `backend/config/internmon.php` | 200 meter |
| Batas jam jurnal per hari | `backend/config/internmon.php` | 12 jam |
| Nilai maksimal | `backend/config/internmon.php` | 90 |
| Unsur dan bobot penilaian | Menu **Master data → Kriteria penilaian** | Sesuai formulir; bobot 1 di formulir = 5% |

Jam masuk, toleransi, batas jam, dan lama simpan data masih asumsi. Konfirmasikan dulu ke pembimbing lapangan.

## Pemeliharaan

Jalankan dari folder `backend`.

| Perintah | Fungsi |
|---|---|
| `php artisan cadangan:buat` | Mencadangkan database dan dokumen ke `backend/storage/app/cadangan` |
| `php artisan cadangan:pulihkan "berkas.zip"` | Memulihkan cadangan; **menimpa isi database sekarang** |
| `php artisan admin:buat email@perusahaan "Nama"` | Membuat akun admin dengan password sementara |
| `php artisan peserta:anonimkan` | Menghitung peserta arsip yang melewati batas simpan 2 tahun |
| `php artisan peserta:anonimkan --jalankan` | Menganonimkan peserta tersebut; **tidak bisa dibatalkan** |

Selama aplikasi menyala, pengingat dikirim tiap pukul 07.00 dan cadangan dibuat tiap pukul 12.00. Yang disimpan hanya 14 cadangan terakhir. Salin cadangannya ke tempat lain juga, karena tersimpan di laptop yang sama.

## Sebelum dipakai dengan data asli

- [ ] Pasang di server dengan HTTPS. `Jalankan.cmd` dan `Jalankan-Wifi.cmd` hanya untuk demo.
- [ ] Beri password untuk pengguna `root` MySQL, yang bawaannya kosong.
- [ ] Ubah `AKUN_CONTOH=false` di `backend/.env`, tutup aplikasi, lalu kosongkan data contoh dengan `.\Jalankan.cmd -Reset`. **Semua isi database terhapus.**
- [ ] Buat admin pertama dengan `php artisan admin:buat`.
- [ ] Isi universitas, program studi, periode, hari libur, dan titik absensi tiap lokasi.
- [ ] Konfirmasikan aturan yang masih asumsi dan izin pemakaian logo.
- [ ] Simpan cadangan di luar server.

Aplikasi belum mengirim email. Notifikasi hanya muncul di dalam aplikasi, dan password awal peserta diberikan langsung oleh admin.

Jangan membagikan `backend/.env` karena berisi password database dan kunci aplikasi.
