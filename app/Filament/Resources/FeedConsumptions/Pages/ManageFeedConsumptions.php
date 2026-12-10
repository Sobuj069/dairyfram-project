<?php

namespace App\Filament\Resources\FeedConsumptions\Pages;

use App\Filament\Resources\FeedConsumptions\FeedConsumptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageFeedConsumptions extends ManageRecords
{
    protected static string $resource = FeedConsumptionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
