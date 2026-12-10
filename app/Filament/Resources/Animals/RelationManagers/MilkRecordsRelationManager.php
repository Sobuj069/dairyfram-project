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
use Illuminate\Database\Eloquent\Model;

class MilkRecordsRelationManager extends RelationManager
{
    protected static string $relationship = 'milkRecords';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Milk Production');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            TextInput::make('morning_qty')->label(__('Morning (L)'))->numeric()->default(0)->required(),
            TextInput::make('evening_qty')->label(__('Evening (L)'))->numeric()->default(0)->required(),
            TextInput::make('fat_percent')->label(__('Fat %'))->numeric(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('morning_qty')->label(__('Morning'))->suffix(' L')->alignEnd(),
                TextColumn::make('evening_qty')->label(__('Evening'))->suffix(' L')->alignEnd(),
                TextColumn::make('total_qty')->label(__('Total'))->suffix(' L')->alignEnd()->weight('bold'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
