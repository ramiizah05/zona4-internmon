<?php

use App\Models\Ekspor;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Schedule::command('pengingat:harian')->dailyAt('07:00');
Schedule::command('cadangan:buat')->dailyAt('12:00')->withoutOverlapping();
Schedule::call(function () {
    Ekspor::where('dibuat_at', '<', now()->subDay())->get()->each(function (Ekspor $e) {
        $e->path && Storage::disk('local')->delete($e->path);
        $e->delete();
    });
})->name('hapus-ekspor-lama')->daily();
Schedule::command('queue:prune-failed --hours=168')->daily();
