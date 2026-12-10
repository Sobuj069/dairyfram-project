<?php

namespace App\Filament\Resources\Accounts\Tables;

use App\Models\Account;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Name'))->searchable()->sortable(),
                TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (string $state): string => Account::types()[$state] ?? $state),
                TextColumn::make('account_no')->label(__('Account / Mobile No.'))->searchable()->placeholder('-'),
                TextColumn::make('bank_name')->label(__('Bank Name'))->searchable()->placeholder('-'),
                TextColumn::make('opening_balance')->label(__('Opening Balance'))->money('BDT')->alignEnd()->sortable(),
                TextColumn::make('current_balance')
                    ->label(__('Account Balances'))
                    ->state(fn (Account $record): float => $record->currentBalance())
                    ->money('BDT')
                    ->alignEnd()
                    ->weight('bold')
                    ->color('success'),
                IconColumn::make('is_active')->label(__('Active'))->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
