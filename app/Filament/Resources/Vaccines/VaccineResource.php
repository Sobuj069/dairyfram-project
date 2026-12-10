<?php

namespace App\Filament\Resources\Vaccines;

use App\Filament\Resources\Vaccines\Pages\ManageVaccines;
use App\Models\Vaccine;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class VaccineResource extends Resource
{
    protected static ?string $model = Vaccine::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Health');
    }

    public static function getNavigationLabel(): string
    {
        return __('Vaccine Templates');
    }

    public static function getModelLabel(): string
    {
        return __('Vaccine');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Vaccine Templates');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::HEALTH);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
            Select::make('animal_type_id')->label(__('Animal Type'))->relationship('animalType', 'name'),
            TextInput::make('interval_days')->label(__('Repeat Every (Days)'))->numeric()->suffix(__('days')),
            TextInput::make('dosage')->label(__('Dosage'))->maxLength(120),
            Toggle::make('is_active')->label(__('Active'))->default(true),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Name'))->searchable(),
                TextColumn::make('animalType.name')->label(__('Type'))->badge()->color('info')->placeholder(__('All')),
                TextColumn::make('interval_days')->label(__('Interval'))->suffix(' '.__('days'))->placeholder('-')->alignEnd(),
                TextColumn::make('dosage')->label(__('Dosage'))->placeholder('-'),
                IconColumn::make('is_active')->label(__('Active'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVaccines::route('/')];
    }
}
