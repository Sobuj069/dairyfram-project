<?php

namespace App\Filament\Resources\AnimalPurchases\Pages;

use App\Filament\Resources\AnimalPurchases\AnimalPurchaseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAnimalPurchase extends CreateRecord
{
    protected static string $resource = AnimalPurchaseResource::class;

    protected function afterCreate(): void
    {
        $this->record->syncEffects();
    }
}
