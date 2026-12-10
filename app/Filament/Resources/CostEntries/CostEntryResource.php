<?php

namespace App\Filament\Resources\CostEntries;

use App\Filament\Resources\CostEntries\Pages\ManageCostEntries;
use App\Models\CostEntry;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CostEntryResource extends Resource
{
    protected static ?string $model = CostEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Finance';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Cost Ledger';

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
                TextColumn::make('cost_type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => CostEntry::costTypes()[$state] ?? $state),
                TextColumn::make('costable_type')
                    ->label('Center')
                    ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : 'Farm'),
                TextColumn::make('costable_id')
                    ->label('Target')
                    ->formatStateUsing(fn (CostEntry $record): string => $record->costable?->display_name ?? 'Unallocated'),
                TextColumn::make('description')->searchable()->limit(45),
                TextColumn::make('amount')->money('BDT')->sortable(),
            ])
            ->filters([
                SelectFilter::make('cost_type')->options(CostEntry::costTypes()),
            ])
            ->defaultSort('date', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageCostEntries::route('/')];
    }
}
