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
                Section::make('Supplier (বিক্রেতা)')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->required()->maxLength(255),
                        TextInput::make('company')->maxLength(255),
                        TextInput::make('phone')->tel()->maxLength(30),
                        TextInput::make('email')->email()->maxLength(255),
                        Select::make('type')
                            ->options(Supplier::types())
                            ->default('other')
                            ->native(false)
                            ->required(),
                        TextInput::make('opening_balance')
                            ->label('Opening balance (আগের বাকি)')
                            ->helperText('সাপ্লায়ার আমাদের কাছে কত টাকা পাবে')
                            ->numeric()
                            ->prefix('৳')
                            ->default(0),
                        Textarea::make('address')->columnSpanFull(),
                        Textarea::make('note')->columnSpanFull(),
                        Toggle::make('is_active')->label('Active')->default(true),
                    ]),
            ]);
    }
}
