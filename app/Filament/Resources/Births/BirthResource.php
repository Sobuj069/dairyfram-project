<?php

namespace App\Filament\Resources\Births;

use App\Filament\Resources\Births\Pages\ManageBirths;
use App\Models\Animal;
use App\Models\Birth;
use App\Models\BreedingRecord;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class BirthResource extends Resource
{
    protected static ?string $model = Birth::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Breeding & Production');
    }

    public static function getNavigationLabel(): string
    {
        return __('Births / Calvings');
    }

    public static function getModelLabel(): string
    {
        return __('Birth Record');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Births / Calvings');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('mother_id')
                ->label(__('Mother'))
                ->options(fn () => Animal::living()->where('gender', 'female')->pluck('tag_no', 'id'))
                ->live()
                ->searchable()
                ->required(),
            Select::make('breeding_record_id')
                ->label(__('Breeding Record'))
                ->options(fn (Get $get) => $get('mother_id')
                    ? BreedingRecord::where('animal_id', $get('mother_id'))->pluck('date', 'id')
                    : []),
            DatePicker::make('birth_date')->label(__('Birth Date'))->default(now())->required(),
            Select::make('status')->label(__('Status'))->options(['alive' => __('Alive'), 'stillborn' => __('Stillborn')])->default('alive')->required(),
            TextInput::make('calf_tag_no')->label(__('Newborn Tag No.'))->helperText(__('Leave empty to auto-generate')),
            TextInput::make('calf_name')->label(__('Newborn Name')),
            Select::make('calf_gender')->label(__('Gender'))->options(['female' => __('Female'), 'male' => __('Male')])->default('female')->required(),
            TextInput::make('birth_weight_kg')->label(__('Birth Weight (kg)'))->numeric(),
            Select::make('calf_shed_id')->label(__('Calf Shed'))->relationship('calfShed', 'name'),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('birth_date')->label(__('Birth Date'))->date()->sortable(),
                TextColumn::make('mother.tag_no')->label(__('Mother'))->badge()->color('info')->searchable(),
                TextColumn::make('childAnimal.tag_no')->label(__('Newborn Tag'))->badge()->color('success')->placeholder('-'),
                TextColumn::make('calf_gender')->label(__('Gender'))->badge()->formatStateUsing(fn (string $state): string => __(ucfirst($state))),
                TextColumn::make('birth_weight_kg')->label(__('Weight'))->suffix(' kg')->alignEnd()->placeholder('-'),
                TextColumn::make('status')->label(__('Status'))->badge()->color(fn (string $state): string => $state === 'alive' ? 'success' : 'danger')->formatStateUsing(fn (string $state): string => __(ucfirst($state))),
            ])
            ->defaultSort('birth_date', 'desc')
            ->recordActions([DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBirths::route('/')];
    }
}
