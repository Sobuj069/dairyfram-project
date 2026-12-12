<?php

namespace App\Console\Commands;

use App\Services\FarmReminderService;
use Illuminate\Console\Command;

class SendFarmRemindersCommand extends Command
{
    protected $signature = 'farm:send-reminders {--days=7 : Days ahead for due vaccinations and births} {--expiry-days=30 : Days ahead for medicine expiry} {--force : Send even if already sent today}';

    protected $description = 'Send daily farm operational reminders (vaccines, births, low stock, expiring items, unpaid bills)';

    public function handle(FarmReminderService $service): int
    {
        $sent = $service->sendDueReminders(
            daysAhead: max(1, (int) $this->option('days')),
            expiryDays: max(1, (int) $this->option('expiry-days')),
            force: (bool) $this->option('force')
        );

        $this->info("Sent farm reminder notifications to {$sent} user(s).");

        return self::SUCCESS;
    }
}
