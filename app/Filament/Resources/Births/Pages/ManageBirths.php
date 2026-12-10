<?php

namespace App\Filament\Resources\Births\Pages;

use App\Filament\Resources\Births\BirthResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBirths extends ManageRecords
{
    protected static string $resource = BirthResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
