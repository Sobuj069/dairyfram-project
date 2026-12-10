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
                Section::make(__('Breed'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('animal_type_id')
                            ->label(__('Animal Type'))
                            ->relationship('animalType', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('origin')
                            ->label(__('Origin'))
                            ->maxLength(255),
                        Toggle::make('is_active')->label(__('Active'))->default(true)->inline(false),
                        Textarea::make('description')->label(__('Description'))->columnSpanFull(),
                    ]),
            ]);
    }
}
