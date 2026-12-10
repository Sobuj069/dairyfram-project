<?php

namespace App\Filament\Resources\Transactions;

use App\Filament\Resources\Transactions\Pages\ManageTransactions;
use App\Models\Transaction;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Finance';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Cashbook / Ledger';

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
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('account.name')->label('Account')->badge(),
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => $state === Transaction::TYPE_IN ? 'success' : 'danger')
                    ->formatStateUsing(fn (string $state): string => $state === Transaction::TYPE_IN ? 'Cash IN (+)' : 'Cash OUT (-)'),
                TextColumn::make('category')->badge(),
                TextColumn::make('description')->searchable()->limit(50),
                TextColumn::make('amount')->money('BDT')->sortable(),
            ])
            ->filters([
                SelectFilter::make('account_id')->relationship('account', 'name'),
                SelectFilter::make('type')->options(['in' => 'Cash IN', 'out' => 'Cash OUT']),
            ])
            ->defaultSort('date', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageTransactions::route('/')];
    }
}
