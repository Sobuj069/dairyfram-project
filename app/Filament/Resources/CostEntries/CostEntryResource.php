<?php

namespace App\Filament\Resources\CostEntries;

use App\Filament\Resources\CostEntries\Pages\ManageCostEntries;
use App\Models\CostEntry;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CostEntryResource extends Resource
{
    protected static ?string $model = CostEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Sales & Finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('Cost Ledger');
    }

    public static function getModelLabel(): string
    {
        return __('Cost Entry');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Cost Ledger');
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
                TextColumn::make('cost_type')
                    ->label(__('Cost Type'))
                    ->badge()
                    ->color('warning')
                    ->formatStateUsing(fn (string $state): string => CostEntry::costTypes()[$state] ?? $state),
                TextColumn::make('costable_type')
                    ->label(__('Center'))
                    ->formatStateUsing(fn (?string $state): string => $state ? __(class_basename($state)) : __('Farm'))
                    ->badge()
                    ->color('info'),
                TextColumn::make('costable_id')
                    ->label(__('Target'))
                    ->formatStateUsing(fn (CostEntry $record): string => $record->costable?->display_name ?? __('Unallocated')),
                TextColumn::make('description')->label(__('Description'))->searchable()->limit(45),
                TextColumn::make('amount')->label(__('Amount'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('cost_type')->label(__('Cost Type'))->options(CostEntry::costTypes()),
            ])
            ->defaultSort('date', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageCostEntries::route('/')];
    }
}
