<?php

namespace App\Filament\Resources\AnimalPurchases\Pages;

use App\Filament\Resources\AnimalPurchases\AnimalPurchaseResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAnimalPurchase extends EditRecord
{
    protected static string $resource = AnimalPurchaseResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function afterSave(): void
    {
        $this->record->syncEffects();
    }
}
