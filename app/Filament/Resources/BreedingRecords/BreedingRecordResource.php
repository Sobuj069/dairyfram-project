<?php

namespace App\Filament\Resources\BreedingRecords;

use App\Filament\Resources\BreedingRecords\Pages\ManageBreedingRecords;
use App\Models\Animal;
use App\Models\BreedingRecord;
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

class BreedingRecordResource extends Resource
{
    protected static ?string $model = BreedingRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Breeding & Production';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Breeding / AI';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('animal_id')
                ->label('Female Animal')
                ->options(fn () => Animal::living()->where('gender', 'female')->pluck('tag_no', 'id'))
                ->searchable()
                ->required(),
            DatePicker::make('date')->default(now())->required(),
            Select::make('method')->options(BreedingRecord::methods())->default('ai')->required(),
            Select::make('sire_id')
                ->label('Bull / Sire (if natural)')
                ->options(fn () => Animal::living()->where('gender', 'male')->pluck('tag_no', 'id'))
                ->searchable(),
            TextInput::make('semen_breed')->maxLength(120),
            TextInput::make('semen_code')->maxLength(120),
            TextInput::make('technician')->maxLength(120),
            TextInput::make('cost')->numeric()->prefix('৳')->default(0),
            DatePicker::make('expected_calving_date')->helperText('খালি রাখলে অটো হিসাব হবে'),
            Select::make('status')->options(BreedingRecord::statuses())->default('pending')->required(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('animal.tag_no')->label('Animal')->searchable(),
                TextColumn::make('method')->badge(),
                TextColumn::make('semen_breed')->default('-'),
                TextColumn::make('expected_calving_date')->date()->label('Expected Birth')->sortable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('cost')->money('BDT'),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBreedingRecords::route('/')];
    }
}
