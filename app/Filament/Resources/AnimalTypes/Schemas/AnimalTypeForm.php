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
                Section::make('Animal Type')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('Name (English)')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('name_bn')
                            ->label('নাম (বাংলা)')
                            ->maxLength(255),
                        Select::make('tracking_mode')
                            ->options(AnimalType::trackingModes())
                            ->default(AnimalType::TRACKING_INDIVIDUAL)
                            ->helperText('গরু/ছাগল = Individual, মুরগি/হাঁস = Batch')
                            ->native(false)
                            ->required(),
                        TextInput::make('gestation_days')
                            ->label('Gestation days (গর্ভকাল)')
                            ->numeric()
                            ->minValue(1)
                            ->suffix('days'),
                        Toggle::make('produces_milk')->label('Produces milk (দুধ)'),
                        Toggle::make('produces_eggs')->label('Produces eggs (ডিম)'),
                        Toggle::make('is_active')->label('Active')->default(true),
                    ]),
            ]);
    }
}
