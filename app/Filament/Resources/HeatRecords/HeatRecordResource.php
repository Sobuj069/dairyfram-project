<?php

namespace App\Filament\Resources\HeatRecords;

use App\Filament\Resources\HeatRecords\Pages\ManageHeatRecords;
use App\Models\Animal;
use App\Models\HeatRecord;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class HeatRecordResource extends Resource
{
    protected static ?string $model = HeatRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Breeding & Production');
    }

    public static function getNavigationLabel(): string
    {
        return __('Heat Logs');
    }

    public static function getModelLabel(): string
    {
        return __('Heat Record');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Heat Logs');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('animal_id')
                ->label(__('Female Animal'))
                ->options(fn () => Animal::living()->where('gender', 'female')->pluck('tag_no', 'id'))
                ->searchable()
                ->required(),
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            TextInput::make('symptoms')->label(__('Symptoms'))->maxLength(255)->columnSpanFull(),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('animal.tag_no')->label(__('Tag No.'))->badge()->color('primary')->searchable(),
                TextColumn::make('animal.name')->label(__('Name'))->placeholder('-'),
                TextColumn::make('symptoms')->label(__('Symptoms'))->placeholder('-'),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageHeatRecords::route('/')];
    }
}
