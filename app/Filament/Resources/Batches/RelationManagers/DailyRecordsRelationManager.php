<?php

namespace App\Filament\Resources\Batches\RelationManagers;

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

class DailyRecordsRelationManager extends RelationManager
{
    protected static string $relationship = 'dailyRecords';

    protected static ?string $title = 'Daily Log (মৃত্যু / খাবার / ওজন / ডিম)';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('date')->default(now())->required(),
            TextInput::make('mortality')->label('Mortality (মৃত্যু)')->numeric()->default(0)->required(),
            TextInput::make('feed_kg')->label('Feed (kg)')->numeric()->default(0)->required(),
            TextInput::make('avg_weight_kg')->label('Avg Weight (kg)')->numeric(),
            TextInput::make('eggs_good')->label('Good Eggs')->numeric()->default(0),
            TextInput::make('eggs_broken')->label('Broken Eggs')->numeric()->default(0),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('mortality')->label('Died')->color('danger'),
                TextColumn::make('feed_kg')->suffix(' kg'),
                TextColumn::make('avg_weight_kg')->suffix(' kg')->default('-'),
                TextColumn::make('eggs_good')->label('Good Eggs'),
                TextColumn::make('eggs_broken')->label('Broken'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
