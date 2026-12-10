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
                Section::make('Account (ক্যাশ / ব্যাংক / মোবাইল ব্যাংকিং)')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->required()->maxLength(255),
                        Select::make('type')
                            ->options(Account::types())
                            ->default('cash')
                            ->native(false)
                            ->live()
                            ->required(),
                        TextInput::make('bank_name')
                            ->maxLength(255)
                            ->visible(fn (Get $get) => $get('type') === 'bank'),
                        TextInput::make('account_no')
                            ->label('Account / Mobile no.')
                            ->maxLength(255)
                            ->visible(fn (Get $get) => $get('type') !== 'cash'),
                        TextInput::make('opening_balance')
                            ->numeric()
                            ->prefix('৳')
                            ->default(0),
                        Toggle::make('is_active')->label('Active')->default(true)->inline(false),
                    ]),
            ]);
    }
}
