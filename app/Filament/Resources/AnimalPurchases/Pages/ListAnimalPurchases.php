<?php

namespace App\Filament\Resources\AnimalPurchases\Pages;

use App\Filament\Resources\AnimalPurchases\AnimalPurchaseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAnimalPurchases extends ListRecords
{
    protected static string $resource = AnimalPurchaseResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
