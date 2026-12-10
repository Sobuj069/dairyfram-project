<?php

namespace App\Filament\Resources\HeatRecords\Pages;

use App\Filament\Resources\HeatRecords\HeatRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageHeatRecords extends ManageRecords
{
    protected static string $resource = HeatRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
