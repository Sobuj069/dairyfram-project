<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Animals\AnimalResource;
use App\Models\Animal;
use App\Support\FarmContext;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class QrTagScanner extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.qr-tag-scanner';

    public string $tagQuery = '';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Livestock');
    }

    public static function getNavigationLabel(): string
    {
        return __('QR Tag Scanner');
    }

    public function getTitle(): string
    {
        return __('Animal QR Tag Scanner');
    }

    public static function canAccess(): bool
    {
        return RoleAccess::allows(RoleAccess::LIVESTOCK);
    }

    public function lookupTag(): void
    {
        $raw = trim($this->tagQuery);
        if ($raw === '') {
            return;
        }

        // Handle either full scan URL or raw tag number.
        if (str_contains($raw, '/')) {
            $raw = trim((string) basename(parse_url($raw, PHP_URL_PATH) ?: $raw));
        }

        $animal = Animal::query()->where('tag_no', $raw)->first();

        if (! $animal) {
            $unscoped = Animal::withoutGlobalScope('farm')->where('tag_no', $raw)->first();
            $user = auth()->user();

            if ($unscoped && ($user?->isAdmin() || $user?->farms()->pluck('farms.id')->contains($unscoped->farm_id) || $user?->farms()->count() === 0)) {
                if ($unscoped->farm_id) {
                    FarmContext::setActiveFarmId((int) $unscoped->farm_id);
                }
                $animal = $unscoped;
            }
        }

        if (! $animal) {
            Notification::make()
                ->title(__('Animal tag :tag not found', ['tag' => $raw]))
                ->warning()
                ->send();

            return;
        }

        $this->redirect(AnimalResource::getUrl('view', ['record' => $animal]));
    }
}
