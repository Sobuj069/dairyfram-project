<?php

namespace App\Filament\Resources\CapitalEntries\Pages;

use App\Filament\Resources\CapitalEntries\CapitalEntryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCapitalEntries extends ManageRecords
{
    protected static string $resource = CapitalEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
