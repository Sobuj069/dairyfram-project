<?php

namespace App\Filament\Resources\Animals\Pages;

use App\Filament\Resources\Animals\AnimalResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListAnimals extends ListRecords
{
    protected static string $resource = AnimalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('qrSheet')
                ->label(__('Print QR Sheet'))
                ->icon(Heroicon::OutlinedQrCode)
                ->color('gray')
                ->url(fn (): string => route('animals.qr-sheet'), shouldOpenInNewTab: true),
            CreateAction::make(),
        ];
    }
}
