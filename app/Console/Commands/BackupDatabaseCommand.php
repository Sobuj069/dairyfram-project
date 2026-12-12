<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'farm:backup {--keep=10 : Number of recent backups to keep}';

    protected $description = 'Create a database backup and prune old backup files';

    public function handle(DatabaseBackupService $service): int
    {
        $backup = $service->createBackup();
        $pruned = $service->pruneBackups(max(1, (int) $this->option('keep')));

        $this->info("Backup created: {$backup['filename']} ({$backup['size']} bytes)");
        if ($pruned > 0) {
            $this->line("Pruned {$pruned} old backup(s).");
        }

        return self::SUCCESS;
    }
}
