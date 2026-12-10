<?php

namespace App\Filament\Resources\StockMovements;

use App\Filament\Resources\StockMovements\Pages\ManageStockMovements;
use App\Models\StockMovement;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Feed & Inventory');
    }

    public static function getNavigationLabel(): string
    {
        return __('Stock Ledger');
    }

    public static function getModelLabel(): string
    {
        return __('Stock Movement');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Stock Ledger');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::INVENTORY_FEED);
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
                TextColumn::make('item.name')->label(__('Item'))->searchable(),
                TextColumn::make('direction')
                    ->label(__('Direction'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === StockMovement::DIRECTION_IN ? __('IN') : __('OUT'))
                    ->color(fn (string $state): string => $state === StockMovement::DIRECTION_IN ? 'success' : 'danger'),
                TextColumn::make('qty')->label(__('Qty'))->numeric(2)->alignEnd(),
                TextColumn::make('unit_cost')->label(__('Unit Cost'))->money('BDT')->alignEnd(),
                TextColumn::make('total_cost')->label(__('Total Cost'))->money('BDT')->alignEnd(),
                TextColumn::make('notes')->label(__('Notes'))->limit(40),
            ])
            ->filters([
                SelectFilter::make('direction')->label(__('Direction'))->options(['in' => __('IN'), 'out' => __('OUT')]),
                SelectFilter::make('item_id')->label(__('Item'))->relationship('item', 'name'),
            ])
            ->defaultSort('date', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageStockMovements::route('/')];
    }
}
