<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

/**
 * Phase 4 (4.4): scheduled daily full backup, keeps last 7.
 * Server cron (one line): * * * * * php artisan schedule:run
 * (the schedule itself is registered in routes/console.php)
 */
class DailyBackupCommand extends Command
{
    protected $signature = 'backup:daily';

    protected $description = 'Create a full database backup in storage/app/backups (keeps last 7)';

    public function handle(BackupService $backups): int
    {
        $path = $backups->writeFullBackupFile();
        $this->info('Backup written: ' . $path);

        return self::SUCCESS;
    }
}
