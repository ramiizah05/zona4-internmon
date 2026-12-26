<?php

use App\Http\Controllers\Api\Admin\DokumenController;
use App\Http\Controllers\Api\Admin\KriteriaController;
use App\Http\Controllers\Api\Admin\MasterController;
use App\Http\Controllers\Api\Admin\PesertaController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Aktivitas\AbsensiController;
use App\Http\Controllers\Api\Aktivitas\BerkasController;
use App\Http\Controllers\Api\Aktivitas\IzinController;
use App\Http\Controllers\Api\Aktivitas\JurnalController;
use App\Http\Controllers\Api\Aktivitas\MilestoneController;
use App\Http\Controllers\Api\Aktivitas\TimesheetController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Evaluasi\DashboardController;
use App\Http\Controllers\Api\Evaluasi\FeedbackController;
use App\Http\Controllers\Api\Evaluasi\LaporanController;
use App\Http\Controllers\Api\Evaluasi\PenilaianController;
use App\Http\Controllers\Api\FotoController;
use App\Http\Controllers\Api\NotifikasiController;
use App\Http\Controllers\Api\PendaftaranController;
use Illuminate\Support\Facades\Route;

foreach (['id', 'user', 'peserta', 'dokumen', 'absensi', 'jurnal', 'milestone', 'izin', 'berkas'] as $p) {
    Route::pattern($p, '[0-9]{1,18}');
}

Route::prefix('v1')->group(function () {
    Route::get('info', [AuthController::class, 'info']);
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::get('pendaftaran/pilihan', [PendaftaranController::class, 'pilihan']);
    Route::post('pendaftaran', [PendaftaranController::class, 'store'])->middleware('throttle:20,1');

    Route::middleware(['auth:sanctum', 'akun.aktif'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::put('auth/password', [AuthController::class, 'password']);
        Route::put('auth/profil', [AuthController::class, 'profil']);
        Route::post('auth/foto', [FotoController::class, 'store']);
        Route::delete('auth/foto', [FotoController::class, 'destroy']);
        Route::get('users/{user}/foto', [FotoController::class, 'show']);

        Route::middleware('password.baru')->group(function () {
            Route::middleware('peran:admin')->group(function () {
                Route::get('users', [UserController::class, 'index']);
                Route::post('users', [UserController::class, 'store']);
                Route::put('users/{user}', [UserController::class, 'update']);
                Route::delete('users/{user}', [UserController::class, 'destroy']);
                Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword']);
                Route::get('dashboard/analitik', [DashboardController::class, 'analitik']);
                Route::get('pembimbing', [UserController::class, 'pembimbing']);

                Route::post('peserta', [PesertaController::class, 'store']);
                Route::put('peserta/{peserta}', [PesertaController::class, 'update']);
                Route::post('peserta/{peserta}/penempatan', [PesertaController::class, 'penempatan']);
                Route::post('peserta/{peserta}/tutup', [PesertaController::class, 'tutup']);
                Route::post('peserta/{peserta}/arsip', [PesertaController::class, 'arsip']);
                Route::post('peserta/{peserta}/penilaian/buka', [PenilaianController::class, 'buka']);

                Route::post('dokumen/{dokumen}/keputusan', [DokumenController::class, 'keputusan']);
                Route::put('kriteria', [KriteriaController::class, 'update']);
            });

            foreach (['universitas', 'prodi', 'unit-kerja', 'periode', 'hari-libur'] as $jenis) {
                Route::get($jenis, [MasterController::class, 'index'])->defaults('jenis', $jenis)->middleware('peran:admin,pembimbing');
                Route::post($jenis, [MasterController::class, 'store'])->defaults('jenis', $jenis)->middleware('peran:admin');
                Route::put("$jenis/{id}", [MasterController::class, 'update'])->defaults('jenis', $jenis)->middleware('peran:admin');
                Route::delete("$jenis/{id}", [MasterController::class, 'destroy'])->defaults('jenis', $jenis)->middleware('peran:admin');
            }

            Route::middleware('peran:admin,pembimbing')->group(function () {
                Route::get('peserta', [PesertaController::class, 'index']);
                Route::get('kriteria', [KriteriaController::class, 'index']);
                Route::get('dashboard', [DashboardController::class, 'index']);
                Route::get('rekap', [LaporanController::class, 'rekap']);
                Route::get('laporan/export', [LaporanController::class, 'export']);
                Route::get('laporan/ekspor/{ekspor}', [LaporanController::class, 'status'])->whereUuid('ekspor');
                Route::get('laporan/ekspor/{ekspor}/unduh', [LaporanController::class, 'unduh'])->whereUuid('ekspor');
            });

            // Akses per peserta di bawah ini diperiksa lagi lewat PesertaPolicy.
            Route::get('peserta/{peserta}', [PesertaController::class, 'show']);
            Route::put('peserta/{peserta}/masa', [PesertaController::class, 'masa'])->middleware('peran:admin,pembimbing');
            Route::get('peserta/{peserta}/aktivitas', [PesertaController::class, 'aktivitas'])->middleware('peran:pembimbing');
            Route::get('peserta/{peserta}/paket', [PesertaController::class, 'paket'])->middleware('peran:admin,peserta,pembimbing');
            Route::get('peserta/{peserta}/dokumen', [DokumenController::class, 'index'])->middleware('peran:admin,peserta,pembimbing');
            Route::post('peserta/{peserta}/dokumen', [DokumenController::class, 'store'])->middleware('peran:admin,peserta');
            Route::get('peserta/{peserta}/penilaian', [PenilaianController::class, 'show']);
            Route::get('peserta/{peserta}/penilaian/cetak', [PenilaianController::class, 'cetak']);
            Route::put('peserta/{peserta}/penilaian', [PenilaianController::class, 'update'])->middleware('peran:pembimbing');
            Route::post('peserta/{peserta}/penilaian/finalisasi', [PenilaianController::class, 'finalisasi'])->middleware('peran:pembimbing');
            Route::get('peserta/{peserta}/feedback', [FeedbackController::class, 'index']);
            Route::post('peserta/{peserta}/feedback', [FeedbackController::class, 'store'])->middleware('peran:pembimbing');

            Route::get('absensi', [AbsensiController::class, 'index'])->middleware('peran:peserta,pembimbing');
            Route::get('absensi/cetak', [AbsensiController::class, 'cetak']);
            Route::post('absensi/check-in', [AbsensiController::class, 'checkIn'])->middleware('peran:peserta');
            Route::post('absensi/check-out', [AbsensiController::class, 'checkOut'])->middleware('peran:peserta');
            Route::post('absensi', [AbsensiController::class, 'catat'])->middleware('peran:pembimbing');
            Route::put('absensi/{absensi}', [AbsensiController::class, 'koreksi'])->middleware('peran:pembimbing');

            Route::middleware('peran:peserta,pembimbing')->group(function () {
                Route::get('jurnal', [JurnalController::class, 'index']);
                Route::get('jurnal/{jurnal}', [JurnalController::class, 'show']);
                Route::get('timesheet', [TimesheetController::class, 'index']);
                Route::get('milestone', [MilestoneController::class, 'index']);
            });
            Route::middleware('peran:peserta')->group(function () {
                Route::post('jurnal', [JurnalController::class, 'store']);
                Route::put('jurnal/{jurnal}', [JurnalController::class, 'update']);
                Route::post('jurnal/{jurnal}/ajukan', [JurnalController::class, 'ajukan']);
                Route::post('jurnal/{jurnal}/lampiran', [JurnalController::class, 'lampiran']);
                Route::post('izin', [IzinController::class, 'store']);
            });
            Route::post('jurnal/{jurnal}/validasi', [JurnalController::class, 'validasi'])->middleware('peran:pembimbing');
            Route::middleware('peran:peserta,pembimbing')->group(function () {
                Route::post('milestone', [MilestoneController::class, 'store']);
                Route::put('milestone/{milestone}', [MilestoneController::class, 'update']);
                Route::get('izin', [IzinController::class, 'index']);
            });
            Route::post('izin/{izin}/keputusan', [IzinController::class, 'keputusan'])->middleware('peran:pembimbing');

            Route::post('files', [BerkasController::class, 'store'])->middleware('peran:admin,peserta');
            Route::get('files/{berkas}', [BerkasController::class, 'show']);

            Route::get('notifikasi', [NotifikasiController::class, 'index']);
            Route::post('notifikasi/baca', [NotifikasiController::class, 'baca']);
        });
    });
});
