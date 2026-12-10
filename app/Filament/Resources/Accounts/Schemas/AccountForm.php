<?php

namespace App\Filament\Resources\Accounts\Schemas;

use App\Models\Account;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class AccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Account'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
                        Select::make('type')
                            ->label(__('Type'))
                            ->options(Account::types())
                            ->default('cash')
                            ->native(false)
                            ->live()
                            ->required(),
                        TextInput::make('bank_name')
                            ->label(__('Bank Name'))
                            ->maxLength(255)
                            ->visible(fn (Get $get) => $get('type') === 'bank'),
                        TextInput::make('account_no')
                            ->label(__('Account / Mobile No.'))
                            ->maxLength(255)
                            ->visible(fn (Get $get) => $get('type') !== 'cash'),
                        TextInput::make('opening_balance')
                            ->label(__('Opening Balance'))
                            ->numeric()
                            ->prefix('৳')
                            ->default(0),
                        Toggle::make('is_active')->label(__('Active'))->default(true)->inline(false),
                    ]),
            ]);
    }
}
