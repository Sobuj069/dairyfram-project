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
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('name_bn')
                    ->searchable(),
                TextColumn::make('tracking_mode')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'batch' ? 'warning' : 'success')
                    ->formatStateUsing(fn (string $state): string => AnimalType::trackingModes()[$state] ?? $state),
                TextColumn::make('gestation_days')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('produces_milk')
                    ->boolean(),
                IconColumn::make('produces_eggs')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
