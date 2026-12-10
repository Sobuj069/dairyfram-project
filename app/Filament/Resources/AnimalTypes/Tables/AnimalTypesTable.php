<?php

namespace App\Filament\Resources\AnimalTypes\Tables;

use App\Models\AnimalType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AnimalTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Name (English)'))->searchable()->sortable(),
                TextColumn::make('name_bn')->label(__('Name (Bangla)'))->searchable()->placeholder('-'),
                TextColumn::make('tracking_mode')
                    ->label(__('Tracking Mode'))
                    ->badge()
                    ->color(fn (string $state): string => $state === 'batch' ? 'warning' : 'success')
                    ->formatStateUsing(fn (string $state): string => AnimalType::trackingModes()[$state] ?? $state),
                TextColumn::make('gestation_days')->label(__('Gestation Days'))->numeric()->alignEnd()->placeholder('-')->sortable(),
                IconColumn::make('produces_milk')->label(__('Produces Milk'))->boolean(),
                IconColumn::make('produces_eggs')->label(__('Produces Eggs'))->boolean(),
                IconColumn::make('is_active')->label(__('Active'))->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
