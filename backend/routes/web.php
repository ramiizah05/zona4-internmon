<?php

use Illuminate\Support\Facades\Route;

// Semua alamat selain API disajikan oleh aplikasi React hasil `npm run build`.
Route::get('/{path?}', function () {
    $index = public_path('spa/index.html');
    abort_unless(is_file($index), 503, 'Tampilan belum dibangun. Jalankan "npm run build" di folder frontend.');

    return response()->file($index, ['Cache-Control' => 'no-cache']);
})->where('path', '^(?!(api|sanctum|spa)(/|$)|up$).*');
