<?php

namespace App\Services;

use App\Models\BreedingRecord;
use App\Models\FarmSetting;
use App\Models\Item;
use App\Models\Sale;
use App\Models\User;
use App\Models\Vaccination;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Cache;

class FarmReminderService
{
    /**
     * Collect counts of upcoming/due operational farm reminders.
     *
     * @return array{dueVaccinations: int, upcomingBirths: int, lowStockItems: int, expiringItems: int, unpaidSales: int}
     */
    public function collectSummary(int $daysAhead = 7, int $expiryDays = 30): array
    {
        $today = now()->toDateString();
        $untilDate = now()->addDays($daysAhead)->toDateString();
        $expiryUntil = now()->addDays($expiryDays)->toDateString();

        return [
            'dueVaccinations' => Vaccination::query()
                ->whereNotNull('next_due_date')
                ->whereDate('next_due_date', '<=', $untilDate)
                ->count(),
            'upcomingBirths' => BreedingRecord::query()
                ->where('status', 'pregnant')
                ->whereNotNull('expected_calving_date')
                ->whereDate('expected_calving_date', '<=', $untilDate)
                ->count(),
            'lowStockItems' => Item::query()->lowStock()->count(),
            'expiringItems' => Item::query()
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '<=', $expiryUntil)
                ->whereDate('expiry_date', '>=', $today)
                ->count(),
            'unpaidSales' => Sale::query()
                ->where('payment_status', '!=', 'paid')
                ->count(),
        ];
    }

    /**
     * Send database notifications to active admins and managers when reminders are pending.
     */
    public function sendDueReminders(int $daysAhead = 7, int $expiryDays = 30, bool $force = false): int
    {
        $cacheKey = 'farm_reminders_sent_'.now()->toDateString();
        if (! $force && Cache::has($cacheKey)) {
            return 0;
        }

        $summary = $this->collectSummary($daysAhead, $expiryDays);
        $total = array_sum($summary);

        if ($total === 0) {
            return 0;
        }

        $recipients = User::query()
            ->where('is_active', true)
            ->role(['admin', 'manager'])
            ->get();

        if ($recipients->isEmpty()) {
            return 0;
        }

        $lines = array_filter([
            $summary['dueVaccinations'] > 0 ? __('Due Vaccinations').": {$summary['dueVaccinations']}" : null,
            $summary['upcomingBirths'] > 0 ? __('Upcoming Births').": {$summary['upcomingBirths']}" : null,
            $summary['lowStockItems'] > 0 ? __('Low Stock Items').": {$summary['lowStockItems']}" : null,
            $summary['expiringItems'] > 0 ? __('Expiring Items').": {$summary['expiringItems']}" : null,
            $summary['unpaidSales'] > 0 ? __('Unpaid Sales').": {$summary['unpaidSales']}" : null,
        ]);

        Notification::make()
            ->title(__('Daily Farm Reminders (:count)', ['count' => $total]))
            ->body(implode(' · ', $lines))
            ->warning()
            ->sendToDatabase($recipients);

        Cache::put($cacheKey, true, now()->endOfDay());

        $settings = FarmSetting::current();
        if ($settings->sms_enabled && $settings->sms_send_on_reminders && filled($settings->phone)) {
            app(SmsService::class)->sendReminderAlertSms((string) $settings->phone, $summary);
        }

        return $recipients->count();
    }
}
