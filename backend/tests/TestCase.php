<?php

namespace Tests;

use App\Models\Peserta;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected $seeder = DemoSeeder::class;

    public const HARI_INI = '2026-12-22';

    protected function setUp(): void
    {
        // Selasa pagi: hari kerja, sebelum batas terlambat.
        Carbon::setTestNow(Carbon::parse(self::HARI_INI.'T07:05:00+07:00'));
        parent::setUp();
        config(['internmon.akun_contoh' => true]);
    }

    protected function sebagai(string $email): User
    {
        // Tiap pengguna mulai dari sesi bersih, seperti browser yang berbeda.
        Auth::forgetGuards();
        $this->flushHeaders();
        $this->app['session']->flush();
        $u = User::where('email', $email)->firstOrFail();
        $this->actingAs($u);

        return $u;
    }

    protected function peserta(string $email): Peserta
    {
        return User::where('email', $email)->firstOrFail()->peserta;
    }
}
