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

    protected static string|UnitEnum|null $navigationGroup = 'Feed & Inventory';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Stock Ledger';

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
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('item.name')->label('Item')->searchable(),
                TextColumn::make('direction')
                    ->badge()
                    ->color(fn (string $state): string => $state === StockMovement::DIRECTION_IN ? 'success' : 'danger'),
                TextColumn::make('qty')->numeric(2),
                TextColumn::make('unit_cost')->money('BDT'),
                TextColumn::make('total_cost')->money('BDT'),
                TextColumn::make('notes')->limit(40),
            ])
            ->filters([
                SelectFilter::make('direction')->options(['in' => 'IN', 'out' => 'OUT']),
                SelectFilter::make('item_id')->relationship('item', 'name'),
            ])
            ->defaultSort('date', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageStockMovements::route('/')];
    }
}
