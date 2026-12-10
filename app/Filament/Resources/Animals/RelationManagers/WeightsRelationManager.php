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
use Illuminate\Database\Eloquent\Model;

class WeightsRelationManager extends RelationManager
{
    protected static string $relationship = 'weights';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Weight History');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            TextInput::make('weight_kg')->label(__('Weight (kg)'))->numeric()->suffix('kg')->required(),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('weight_kg')->label(__('Weight (kg)'))->suffix(' kg')->alignEnd()->sortable(),
                TextColumn::make('notes')->label(__('Notes'))->limit(40),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
