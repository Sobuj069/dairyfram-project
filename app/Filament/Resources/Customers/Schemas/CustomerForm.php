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
                Section::make('Customer (ক্রেতা)')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->required()->maxLength(255),
                        TextInput::make('phone')->tel()->maxLength(30),
                        TextInput::make('email')->email()->maxLength(255),
                        Select::make('type')
                            ->options(Customer::types())
                            ->default('retail')
                            ->native(false)
                            ->required(),
                        TextInput::make('opening_balance')
                            ->label('Opening balance (আগের পাওনা)')
                            ->helperText('ক্রেতার কাছে আমরা কত টাকা পাবো')
                            ->numeric()
                            ->prefix('৳')
                            ->default(0),
                        Toggle::make('is_active')->label('Active')->default(true)->inline(false),
                        Textarea::make('address')->columnSpanFull(),
                        Textarea::make('note')->columnSpanFull(),
                    ]),
            ]);
    }
}
