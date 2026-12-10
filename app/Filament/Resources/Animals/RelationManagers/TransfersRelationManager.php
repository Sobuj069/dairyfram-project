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

class TransfersRelationManager extends RelationManager
{
    protected static string $relationship = 'transfers';

    protected static ?string $title = 'Shed Transfers (শেড বদল)';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('to_shed_id')
                ->label('Transfer To Shed')
                ->relationship('toShed', 'name')
                ->required(),
            DatePicker::make('transfer_date')->default(now())->required(),
            TextInput::make('reason')->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('transfer_date')->date()->sortable(),
                TextColumn::make('fromShed.name')->label('From')->default('-'),
                TextColumn::make('toShed.name')->label('To'),
                TextColumn::make('reason')->default('-'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([DeleteAction::make()]);
    }
}
