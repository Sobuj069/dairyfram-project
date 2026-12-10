<?php

namespace App\Filament\Resources\MilkUsages\Pages;

use App\Filament\Resources\MilkUsages\MilkUsageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMilkUsages extends ManageRecords
{
    protected static string $resource = MilkUsageResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
