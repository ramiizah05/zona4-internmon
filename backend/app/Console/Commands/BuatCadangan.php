<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use ZipArchive;

class BuatCadangan extends Command
{
    protected $signature = 'cadangan:buat';

    protected $description = 'Cadangkan database dan folder dokumen ke storage/app/cadangan';

    public function handle(): int
    {
        $db = config('database.connections.mysql');
        $folder = config('internmon.folder_cadangan');
        File::ensureDirectoryExists($folder);
        $nama = 'zona4_'.now()->format('Y-m-d_His');
        $sql = "$folder/$nama.sql";

        try {
            // Password lewat variabel lingkungan supaya tidak terlihat di daftar proses.
            (new Process([
                config('internmon.mysqldump'), "--host={$db['host']}", "--port={$db['port']}", "--user={$db['username']}",
                '--single-transaction', '--no-tablespaces', '--default-character-set=utf8mb4', "--result-file=$sql",
                "--ignore-table={$db['database']}.sessions", "--ignore-table={$db['database']}.cache",
                "--ignore-table={$db['database']}.cache_locks", $db['database'],
            ], null, ['MYSQL_PWD' => $db['password']], null, 300))->mustRun();

            $zip = new ZipArchive;
            if ($zip->open("$folder/$nama.zip", ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                $this->error('Tidak bisa membuat berkas zip.');

                return self::FAILURE;
            }
            $zip->addFile($sql, 'database.sql');
            foreach (Storage::disk('local')->allFiles('berkas') as $f) {
                $zip->addFile(Storage::disk('local')->path($f), $f);
            }
            $zip->close();
        } finally {
            File::delete($sql);
        }

        collect(File::glob("$folder/zona4_*.zip"))->sortDesc()->skip(config('internmon.jumlah_cadangan'))->each(fn ($f) => File::delete($f));
        $this->info("Cadangan dibuat: $folder/$nama.zip");

        return self::SUCCESS;
    }
}
