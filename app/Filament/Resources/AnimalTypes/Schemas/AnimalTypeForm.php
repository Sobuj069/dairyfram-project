<?php

namespace App\Filament\Resources\AnimalTypes\Schemas;

use App\Models\AnimalType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AnimalTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Animal Type'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name (English)'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('name_bn')
                            ->label(__('Name (Bangla)'))
                            ->maxLength(255),
                        Select::make('tracking_mode')
                            ->label(__('Tracking Mode'))
                            ->options(AnimalType::trackingModes())
                            ->default(AnimalType::TRACKING_INDIVIDUAL)
                            ->helperText(__('Use Individual for cows/goats, Batch for poultry/ducks'))
                            ->native(false)
                            ->required(),
                        TextInput::make('gestation_days')
                            ->label(__('Gestation Days'))
                            ->numeric()
                            ->minValue(1)
                            ->suffix(__('days')),
                        Toggle::make('produces_milk')->label(__('Produces Milk')),
                        Toggle::make('produces_eggs')->label(__('Produces Eggs')),
                        Toggle::make('is_active')->label(__('Active'))->default(true),
                    ]),
            ]);
    }
}
