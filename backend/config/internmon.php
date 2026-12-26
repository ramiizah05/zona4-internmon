<?php

return [
    'perusahaan' => 'PT Pertamina Hulu Rokan Regional 1 Zona 4 Prabumulih',

    // Aturan berikut masih asumsi dan perlu dikonfirmasi ke pembimbing lapangan.
    'jam_masuk' => '07:00',
    'toleransi_menit' => 15,
    'maks_menit_per_hari' => 12 * 60,

    // Skala di Formulir Penilaian PKL/TA. Padanannya: frontend/src/lib/aturan.js.
    'nilai_maksimal' => 90,

    // Check-in dan check-out hanya diterima dalam jarak ini dari titik lokasi penugasan peserta.
    'radius_absensi_meter' => 200,

    'akun_contoh' => (bool) env('AKUN_CONTOH', false),
    'batas_antrean' => (int) env('LAPORAN_BATAS_ANTREAN', 500),
    'mysqldump' => env('MYSQLDUMP_PATH', 'mysqldump'),
    'mysql' => env('MYSQL_PATH', 'mysql'),
    'folder_cadangan' => storage_path('app/cadangan'),
    'jumlah_cadangan' => 14,
];
