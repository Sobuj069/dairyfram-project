<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Customer'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
                        TextInput::make('phone')->label(__('Phone'))->tel()->maxLength(30),
                        TextInput::make('email')->label(__('Email'))->email()->maxLength(255),
                        Select::make('type')->label(__('Type'))->options(Customer::types())->default('retail')->native(false)->required(),
                        TextInput::make('opening_balance')
                            ->label(__('Opening Balance'))
                            ->helperText(__('Amount receivable from this customer'))
                            ->numeric()
                            ->prefix('৳')
                            ->default(0),
                        Toggle::make('is_active')->label(__('Active'))->default(true)->inline(false),
                        Textarea::make('address')->label(__('Address'))->columnSpanFull(),
                        Textarea::make('note')->label(__('Notes'))->columnSpanFull(),
                    ]),
            ]);
    }
}
