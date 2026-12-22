<?php

namespace App\Console\Commands;

use App\Services\NotificationService;
use Illuminate\Console\Command;

/** Phase 4 (4.6): daily low-stock / closing / credit / subscription checks. */
class CheckNotificationsCommand extends Command
{
    protected $signature = 'notifications:check';

    protected $description = 'Generate in-app notifications (low stock, closing pending, credit limit, subscription expiry)';

    public function handle(NotificationService $notifications): int
    {
        $notifications->checkAll();
        $this->info('Notification checks complete.');

        return self::SUCCESS;
    }
}
