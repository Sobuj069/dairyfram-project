<?php

namespace App\Filament\Resources\PregnancyChecks;

use App\Filament\Resources\PregnancyChecks\Pages\ManagePregnancyChecks;
use App\Models\Animal;
use App\Models\BreedingRecord;
use App\Models\PregnancyCheck;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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

class PregnancyCheckResource extends Resource
{
    protected static ?string $model = PregnancyCheck::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Breeding & Production';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Pregnancy Checks';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('animal_id')
                ->label('Animal')
                ->options(fn () => Animal::living()->where('gender', 'female')->pluck('tag_no', 'id'))
                ->live()
                ->searchable()
                ->required(),
            Select::make('breeding_record_id')
                ->label('Breeding Record')
                ->options(fn (Get $get) => $get('animal_id')
                    ? BreedingRecord::where('animal_id', $get('animal_id'))->get()->pluck('date', 'id')
                    : []),
            DatePicker::make('check_date')->default(now())->required(),
            Select::make('result')->options(PregnancyCheck::results())->default('pregnant')->required(),
            TextInput::make('checked_by')->maxLength(120),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('check_date')->date()->sortable(),
                TextColumn::make('animal.tag_no')->label('Animal')->searchable(),
                TextColumn::make('result')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'pregnant' ? 'success' : ($state === 'not_pregnant' ? 'danger' : 'warning')),
                TextColumn::make('checked_by')->default('-'),
            ])
            ->defaultSort('check_date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePregnancyChecks::route('/')];
    }
}
