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
                Section::make(__('Shed / House'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
                        TextInput::make('code')->label(__('Code'))->required()->unique(ignoreRecord: true)->maxLength(50)->placeholder('SH-01'),
                        Select::make('animal_type_id')
                            ->label(__('For Animal Type'))
                            ->relationship('animalType', 'name')
                            ->helperText(__('Leave empty to allow any animal type'))
                            ->preload(),
                        TextInput::make('capacity')->label(__('Capacity'))->numeric()->minValue(0)->default(0)->required(),
                        Toggle::make('is_active')->label(__('Active'))->default(true),
                        Textarea::make('description')->label(__('Description'))->columnSpanFull(),
                    ]),
            ]);
    }
}
