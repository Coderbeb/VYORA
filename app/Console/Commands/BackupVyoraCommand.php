<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class BackupVyoraCommand extends Command
{
    protected $signature = 'vyora:backup';

    protected $description = 'Create a safe timestamped database backup inside storage/app/backups.';

    public function handle(): int
    {
        $dir = storage_path('app/backups');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $driver = config('database.default', 'sqlite');
        $stamp = now()->format('Ymd_His');

        if ($driver === 'sqlite') {
            $src = config('database.connections.sqlite.database');
            if (!$src || !is_file($src)) {
                $this->error("SQLite database file not found: {$src}");
                return self::FAILURE;
            }
            $dest = "{$dir}/vyora_sqlite_{$stamp}.sqlite";
            if (!copy($src, $dest)) {
                $this->error('Failed to copy SQLite database.');
                return self::FAILURE;
            }
            $this->info("SQLite backup saved: {$dest} (" . filesize($dest) . ' bytes)');
            return self::SUCCESS;
        }

        $this->info("MySQL detected. Run: mysqldump -u <user> -p " . config('database.connections.mysql.database') . " > {$dir}/vyora_mysql_{$stamp}.sql");
        return self::SUCCESS;
    }
}
