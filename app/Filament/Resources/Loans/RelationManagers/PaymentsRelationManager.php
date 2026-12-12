<?php

namespace App\Filament\Resources\Loans\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Repayments');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('account_id')->label(__('Paid From Account'))->relationship('account', 'name')->preload()->required(),
            DatePicker::make('payment_date')->label(__('Payment Date'))->default(now())->required(),
            TextInput::make('principal_paid')->label(__('Principal Paid'))->numeric()->prefix('৳')->minValue(0)->required(),
            TextInput::make('interest_paid')->label(__('Interest Paid'))->numeric()->prefix('৳')->default(0),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('payment_date')->label(__('Payment Date'))->date()->sortable(),
                TextColumn::make('account.name')->label(__('Account'))->badge()->color('info'),
                TextColumn::make('principal_paid')->label(__('Principal Paid'))->money('BDT')->alignEnd(),
                TextColumn::make('interest_paid')->label(__('Interest Paid'))->money('BDT')->alignEnd(),
                TextColumn::make('total_paid')->label(__('Total Paid'))->money('BDT')->alignEnd(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
