<?php

namespace App\Filament\Resources\Animals\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class TransfersRelationManager extends RelationManager
{
    protected static string $relationship = 'transfers';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Shed Transfers');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('to_shed_id')
                ->label(__('Transfer To Shed'))
                ->relationship('toShed', 'name')
                ->required(),
            DatePicker::make('transfer_date')->label(__('Transfer Date'))->default(now())->required(),
            TextInput::make('reason')->label(__('Reason'))->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('transfer_date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('fromShed.name')->label(__('From'))->default('-'),
                TextColumn::make('toShed.name')->label(__('To')),
                TextColumn::make('reason')->label(__('Reason'))->default('-'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([DeleteAction::make()]);
    }
}
