<?php

namespace App\Filament\Resources\Breeds\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BreedForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Breed (জাত)')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('animal_type_id')
                            ->label('Animal type')
                            ->relationship('animalType', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('origin')
                            ->label('Origin (উৎপত্তি)')
                            ->maxLength(255),
                        Toggle::make('is_active')->label('Active')->default(true)->inline(false),
                        Textarea::make('description')->columnSpanFull(),
                    ]),
            ]);
    }
}
