<?php

namespace App\Filament\Resources\Animals\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MilkRecordsRelationManager extends RelationManager
{
    protected static string $relationship = 'milkRecords';

    protected static ?string $title = 'Milk Production (দুধ)';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('date')->default(now())->required(),
            TextInput::make('morning_qty')->label('Morning (L)')->numeric()->default(0)->required(),
            TextInput::make('evening_qty')->label('Evening (L)')->numeric()->default(0)->required(),
            TextInput::make('fat_percent')->label('Fat %')->numeric(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('morning_qty')->suffix(' L'),
                TextColumn::make('evening_qty')->suffix(' L'),
                TextColumn::make('total_qty')->label('Total')->suffix(' L')->weight('bold'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
