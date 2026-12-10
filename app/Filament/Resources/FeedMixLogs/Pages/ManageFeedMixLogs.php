<?php

namespace App\Filament\Resources\FeedMixLogs\Pages;

use App\Filament\Resources\FeedMixLogs\FeedMixLogResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageFeedMixLogs extends ManageRecords
{
    protected static string $resource = FeedMixLogResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
