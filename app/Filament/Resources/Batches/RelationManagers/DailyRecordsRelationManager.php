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
use Illuminate\Database\Eloquent\Model;

class DailyRecordsRelationManager extends RelationManager
{
    protected static string $relationship = 'dailyRecords';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Daily Log');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            TextInput::make('mortality')->label(__('Mortality'))->numeric()->default(0)->required(),
            TextInput::make('feed_kg')->label(__('Feed (kg)'))->numeric()->default(0)->required(),
            TextInput::make('avg_weight_kg')->label(__('Avg Weight (kg)'))->numeric(),
            TextInput::make('eggs_good')->label(__('Good Eggs'))->numeric()->default(0),
            TextInput::make('eggs_broken')->label(__('Broken Eggs'))->numeric()->default(0),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('mortality')->label(__('Died'))->color('danger')->alignEnd(),
                TextColumn::make('feed_kg')->label(__('Feed'))->suffix(' kg')->alignEnd(),
                TextColumn::make('avg_weight_kg')->label(__('Avg Weight'))->suffix(' kg')->alignEnd()->placeholder('-'),
                TextColumn::make('eggs_good')->label(__('Good Eggs'))->alignEnd(),
                TextColumn::make('eggs_broken')->label(__('Broken'))->alignEnd(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
