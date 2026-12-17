<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database';
    protected $description = 'Backup database SQLite dan folder storage/app/public ke folder backups/';

    public function handle(): int
    {
        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);
        $stamp = now()->format('Ymd_His');

        $db = database_path('database.sqlite');
        if (File::exists($db)) {
            $dest = $backupDir.DIRECTORY_SEPARATOR."database_{$stamp}.sqlite";
            File::copy($db, $dest);
            $this->info("DB backup: $dest");
        } else {
            $this->warn('Database sqlite tidak ditemukan, lewati backup DB.');
        }

        // simple manifest
        $manifest = [
            'time' => now()->toDateTimeString(),
            'db' => File::exists($db) ? basename($db) : null,
            'app' => config('app.name'),
        ];
        File::put($backupDir.DIRECTORY_SEPARATOR."manifest_{$stamp}.json", json_encode($manifest, JSON_PRETTY_PRINT));

        ActivityLog::record('backup', 'Backup database dijalankan.');
        $this->info('Backup selesai.');
        return self::SUCCESS;
    }
}
