<?php

namespace App\Filament\Resources\Suppliers\Tables;

use App\Models\Supplier;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SuppliersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Name'))->searchable()->sortable(),
                TextColumn::make('company')->label(__('Company'))->searchable()->placeholder('-'),
                TextColumn::make('phone')->label(__('Phone'))->searchable()->placeholder('-'),
                TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (string $state): string => Supplier::types()[$state] ?? $state),
                TextColumn::make('opening_balance')->label(__('Opening Balance'))->money('BDT')->alignEnd()->sortable(),
                TextColumn::make('payable')
                    ->label(__('Payable'))
                    ->state(fn (Supplier $record): float => $record->currentPayable())
                    ->money('BDT')
                    ->alignEnd()
                    ->color(fn (Supplier $record): string => $record->currentPayable() > 0 ? 'danger' : 'success'),
                IconColumn::make('is_active')->label(__('Active'))->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
