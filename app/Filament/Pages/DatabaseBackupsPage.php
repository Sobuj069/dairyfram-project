<?php

namespace App\Filament\Pages;

use App\Services\DatabaseBackupService;
use App\Services\FarmReminderService;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

class DatabaseBackupsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.database-backups';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('System');
    }

    public static function getNavigationLabel(): string
    {
        return __('Backups & Reminders');
    }

    public function getTitle(): string
    {
        return __('Database Backups & Daily Reminders');
    }

    public static function canAccess(): bool
    {
        return RoleAccess::allows(RoleAccess::ADMIN_ONLY);
    }

    public function createBackup(): void
    {
        $backup = app(DatabaseBackupService::class)->createBackup();

        Notification::make()
            ->title(__('Backup created: :file', ['file' => $backup['filename']]))
            ->success()
            ->send();
    }

    public function downloadBackup(string $filename): ?BinaryFileResponse
    {
        $path = app(DatabaseBackupService::class)->resolveBackupPath($filename);
        if ($path === null) {
            Notification::make()->title(__('Backup file not found'))->danger()->send();

            return null;
        }

        return response()->download($path, basename($path));
    }

    public function deleteBackup(string $filename): void
    {
        if (app(DatabaseBackupService::class)->deleteBackup($filename)) {
            Notification::make()->title(__('Backup deleted'))->success()->send();
        }
    }

    public function sendRemindersNow(): void
    {
        $sent = app(FarmReminderService::class)->sendDueReminders(force: true);

        Notification::make()
            ->title(__('Reminder notifications sent to :count user(s)', ['count' => $sent]))
            ->success()
            ->send();
    }

    /**
     * @return Collection<int, array{filename: string, path: string, size: int, created_at: string}>
     */
    public function getBackups(): Collection
    {
        return app(DatabaseBackupService::class)->listBackups();
    }

    /**
     * @return array{dueVaccinations: int, upcomingBirths: int, lowStockItems: int, expiringItems: int, unpaidSales: int}
     */
    public function getReminderSummary(): array
    {
        return app(FarmReminderService::class)->collectSummary();
    }
}
