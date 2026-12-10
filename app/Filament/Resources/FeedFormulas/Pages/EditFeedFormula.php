<?php

namespace App\Filament\Resources\FeedFormulas\Pages;

use App\Filament\Resources\FeedFormulas\FeedFormulaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFeedFormula extends EditRecord
{
    protected static string $resource = FeedFormulaResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
