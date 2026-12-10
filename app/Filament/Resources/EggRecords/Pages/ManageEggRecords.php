<?php

namespace App\Filament\Resources\EggRecords\Pages;

use App\Filament\Resources\EggRecords\EggRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageEggRecords extends ManageRecords
{
    protected static string $resource = EggRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
