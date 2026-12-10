<?php

namespace App\Filament\Resources\Sheds\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ShedForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Shed / House')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->placeholder('SH-01'),
                        Select::make('animal_type_id')
                            ->label('For animal type')
                            ->relationship('animalType', 'name')
                            ->helperText('খালি রাখলে যেকোনো পশুর জন্য')
                            ->preload(),
                        TextInput::make('capacity')
                            ->label('Capacity (ধারণক্ষমতা)')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        Toggle::make('is_active')->label('Active')->default(true),
                        Textarea::make('description')->columnSpanFull(),
                    ]),
            ]);
    }
}
