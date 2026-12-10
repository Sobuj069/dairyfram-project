<?php

namespace App\Filament\Resources\Animals\RelationManagers;

use App\Models\CostEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CostEntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'costEntries';

    protected static ?string $title = 'Cost Ledger (খরচের হিসাব)';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('cost_type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => CostEntry::costTypes()[$state] ?? $state),
                TextColumn::make('description')->searchable(),
                TextColumn::make('amount')->money('BDT')->sortable(),
            ])
            ->defaultSort('date', 'desc');
    }
}
