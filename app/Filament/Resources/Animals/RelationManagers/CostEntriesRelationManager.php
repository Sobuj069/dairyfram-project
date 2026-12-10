<?php

namespace App\Filament\Resources\Animals\RelationManagers;

use App\Models\CostEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CostEntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'costEntries';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Cost Ledger');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('cost_type')
                    ->label(__('Cost Type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => CostEntry::costTypes()[$state] ?? $state),
                TextColumn::make('description')->label(__('Description'))->searchable(),
                TextColumn::make('amount')->label(__('Amount'))->money('BDT')->alignEnd()->sortable(),
            ])
            ->defaultSort('date', 'desc');
    }
}
