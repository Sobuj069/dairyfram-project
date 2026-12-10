<?php

namespace App\Filament\Resources\Transactions;

use App\Filament\Resources\Transactions\Pages\ManageTransactions;
use App\Models\Transaction;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Sales & Finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('Cashbook / Ledger');
    }

    public static function getModelLabel(): string
    {
        return __('Transaction');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Cashbook / Ledger');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('account.name')->label(__('Account'))->badge()->color('info'),
                TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->color(fn (string $state): string => $state === Transaction::TYPE_IN ? 'success' : 'danger')
                    ->formatStateUsing(fn (string $state): string => $state === Transaction::TYPE_IN ? __('Cash IN (+)') : __('Cash OUT (-)')),
                TextColumn::make('category')->label(__('Category'))->badge()->color('gray'),
                TextColumn::make('description')->label(__('Description'))->searchable()->limit(50),
                TextColumn::make('amount')->label(__('Amount'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('account_id')->label(__('Account'))->relationship('account', 'name'),
                SelectFilter::make('type')->label(__('Type'))->options(['in' => __('Cash IN (+)'), 'out' => __('Cash OUT (-)')]),
            ])
            ->defaultSort('date', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageTransactions::route('/')];
    }
}
