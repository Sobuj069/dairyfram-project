<?php

namespace App\Filament\Resources\Animals\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WeightsRelationManager extends RelationManager
{
    protected static string $relationship = 'weights';

    protected static ?string $title = 'Weight History (ওজন)';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('date')->default(now())->required(),
            TextInput::make('weight_kg')->label('Weight (kg)')->numeric()->suffix('kg')->required(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('weight_kg')->label('Weight (kg)')->suffix(' kg')->sortable(),
                TextColumn::make('notes')->limit(40),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
