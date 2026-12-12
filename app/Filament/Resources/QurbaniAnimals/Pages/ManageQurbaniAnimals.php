<?php

namespace App\Filament\Resources\QurbaniAnimals\Pages;

use App\Filament\Resources\QurbaniAnimals\QurbaniAnimalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageQurbaniAnimals extends ManageRecords
{
    protected static string $resource = QurbaniAnimalResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
