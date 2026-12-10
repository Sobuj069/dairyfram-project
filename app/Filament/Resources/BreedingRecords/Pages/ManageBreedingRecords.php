<?php

namespace App\Filament\Resources\BreedingRecords\Pages;

use App\Filament\Resources\BreedingRecords\BreedingRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBreedingRecords extends ManageRecords
{
    protected static string $resource = BreedingRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
