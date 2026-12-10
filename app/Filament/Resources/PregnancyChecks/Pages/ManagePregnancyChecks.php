<?php

namespace App\Filament\Resources\PregnancyChecks\Pages;

use App\Filament\Resources\PregnancyChecks\PregnancyCheckResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePregnancyChecks extends ManageRecords
{
    protected static string $resource = PregnancyCheckResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
