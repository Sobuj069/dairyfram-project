<?php

namespace App\Filament\Resources\Animals\Pages;

use App\Filament\Resources\Animals\AnimalResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewAnimal extends ViewRecord
{
    protected static string $resource = AnimalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printQr')
                ->label(__('Print QR Tag'))
                ->icon(Heroicon::OutlinedQrCode)
                ->color('gray')
                ->url(fn (): string => route('animals.qr-card', $this->record), shouldOpenInNewTab: true),
            EditAction::make(),
        ];
    }
}
