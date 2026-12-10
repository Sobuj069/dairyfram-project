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

    protected static string|UnitEnum|null $navigationGroup = 'Breeding & Production';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Births / Calvings (প্রসব)';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('mother_id')
                ->label('Mother')
                ->options(fn () => Animal::living()->where('gender', 'female')->pluck('tag_no', 'id'))
                ->live()
                ->searchable()
                ->required(),
            Select::make('breeding_record_id')
                ->label('Breeding Record')
                ->options(fn (Get $get) => $get('mother_id')
                    ? BreedingRecord::where('animal_id', $get('mother_id'))->pluck('date', 'id')
                    : []),
            DatePicker::make('birth_date')->default(now())->required(),
            Select::make('status')->options(['alive' => 'Alive (জীবিত)', 'stillborn' => 'Stillborn (মৃত)'])->default('alive')->required(),
            TextInput::make('calf_tag_no')->label('Newborn Tag No.')->helperText('খালি রাখলে অটো ট্যাগ হবে'),
            TextInput::make('calf_name')->label('Newborn Name'),
            Select::make('calf_gender')->options(['female' => 'Female', 'male' => 'Male'])->default('female')->required(),
            TextInput::make('birth_weight_kg')->label('Birth Weight (kg)')->numeric(),
            Select::make('calf_shed_id')->label('Calf Shed')->relationship('calfShed', 'name'),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('birth_date')->date()->sortable(),
                TextColumn::make('mother.tag_no')->label('Mother')->searchable(),
                TextColumn::make('childAnimal.tag_no')->label('Newborn Tag')->badge()->color('success')->default('-'),
                TextColumn::make('calf_gender')->label('Gender')->badge(),
                TextColumn::make('birth_weight_kg')->suffix(' kg')->default('-'),
                TextColumn::make('status')->badge(),
            ])
            ->defaultSort('birth_date', 'desc')
            ->recordActions([DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBirths::route('/')];
    }
}
