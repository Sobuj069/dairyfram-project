<?php

namespace App\Filament\Resources\Deaths\Pages;

use App\Filament\Resources\Deaths\DeathResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageDeaths extends ManageRecords
{
    protected static string $resource = DeathResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
