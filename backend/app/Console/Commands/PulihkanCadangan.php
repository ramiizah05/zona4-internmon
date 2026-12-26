<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use ZipArchive;

class PulihkanCadangan extends Command
{
    protected $signature = 'cadangan:pulihkan {arsip : Berkas zip cadangan} {--database= : Database tujuan, bawaan database aplikasi} {--force}';

    protected $description = 'Pulihkan database (dan dokumen) dari cadangan';

    public function handle(): int
    {
        $db = config('database.connections.mysql');
        $tujuan = $this->option('database') ?: $db['database'];
        $asli = $tujuan === $db['database'];
        if ($asli && ! $this->option('force') && ! $this->confirm("Isi database \"$tujuan\" akan ditimpa. Lanjutkan?")) {
            return self::FAILURE;
        }
        $zip = new ZipArchive;
        if ($zip->open($this->argument('arsip')) !== true) {
            $this->error('Berkas cadangan tidak bisa dibuka.');

            return self::FAILURE;
        }
        // Hanya nama yang dikenal yang diekstrak.
        $isi = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if (preg_match('#^(database\.sql|berkas/[A-Za-z0-9\-]+\.[a-z]+)$#', $n)) {
                $isi[] = $n;
            }
        }
        $folder = storage_path('app/pulih-'.uniqid());
        $zip->extractTo($folder, $isi);
        $zip->close();

        try {
            $sql = fopen("$folder/database.sql", 'r');
            $p = new Process([
                config('internmon.mysql'), "--host={$db['host']}", "--port={$db['port']}", "--user={$db['username']}",
                '--default-character-set=utf8mb4', "--database=$tujuan",
            ], null, ['MYSQL_PWD' => $db['password']], $sql, 600);
            $p->mustRun();
            if ($asli) {
                foreach (File::glob("$folder/berkas/*") as $f) {
                    Storage::disk('local')->put('berkas/'.basename($f), File::get($f));
                }
            }
        } finally {
            File::deleteDirectory($folder);
        }
        $this->info("Database \"$tujuan\" dipulihkan".($asli ? ' beserta dokumennya.' : ' (dokumen tidak disalin).'));

        return self::SUCCESS;
    }
}
