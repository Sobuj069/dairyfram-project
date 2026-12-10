<?php

namespace App\Filament\Resources\Sheds\Pages;

use App\Filament\Resources\Sheds\ShedResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSheds extends ListRecords
{
    protected static string $resource = ShedResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
