<?php

namespace App\Filament\Resources\Sheds\Pages;

use App\Filament\Resources\Sheds\ShedResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShed extends EditRecord
{
    protected static string $resource = ShedResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
