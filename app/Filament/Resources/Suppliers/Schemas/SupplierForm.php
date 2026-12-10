<?php

namespace App\Filament\Resources\Suppliers\Schemas;

use App\Models\Supplier;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SupplierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Supplier'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
                        TextInput::make('company')->label(__('Company'))->maxLength(255),
                        TextInput::make('phone')->label(__('Phone'))->tel()->maxLength(30),
                        TextInput::make('email')->label(__('Email'))->email()->maxLength(255),
                        Select::make('type')->label(__('Type'))->options(Supplier::types())->default('other')->native(false)->required(),
                        TextInput::make('opening_balance')
                            ->label(__('Opening Balance'))
                            ->helperText(__('Amount payable to this supplier'))
                            ->numeric()
                            ->prefix('৳')
                            ->default(0),
                        Textarea::make('address')->label(__('Address'))->columnSpanFull(),
                        Textarea::make('note')->label(__('Notes'))->columnSpanFull(),
                        Toggle::make('is_active')->label(__('Active'))->default(true),
                    ]),
            ]);
    }
}
