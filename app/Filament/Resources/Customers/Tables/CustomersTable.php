<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Models\Customer;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Name'))->searchable()->sortable(),
                TextColumn::make('phone')->label(__('Phone'))->searchable()->placeholder('-'),
                TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (string $state): string => Customer::types()[$state] ?? $state),
                TextColumn::make('opening_balance')->label(__('Opening Balance'))->money('BDT')->alignEnd()->sortable(),
                TextColumn::make('receivable')
                    ->label(__('Receivable'))
                    ->state(fn (Customer $record): float => $record->currentReceivable())
                    ->money('BDT')
                    ->alignEnd()
                    ->color(fn (Customer $record): string => $record->currentReceivable() > 0 ? 'warning' : 'success'),
                IconColumn::make('is_active')->label(__('Active'))->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
