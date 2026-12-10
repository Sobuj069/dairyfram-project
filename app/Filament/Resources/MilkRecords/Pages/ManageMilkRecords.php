<?php

namespace App\Filament\Resources\MilkRecords\Pages;

use App\Filament\Resources\MilkRecords\MilkRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMilkRecords extends ManageRecords
{
    protected static string $resource = MilkRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
