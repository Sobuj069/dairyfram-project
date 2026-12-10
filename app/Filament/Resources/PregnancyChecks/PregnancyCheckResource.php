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

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Breeding & Production');
    }

    public static function getNavigationLabel(): string
    {
        return __('Pregnancy Checks');
    }

    public static function getModelLabel(): string
    {
        return __('Pregnancy Check');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Pregnancy Checks');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('animal_id')
                ->label(__('Animal'))
                ->options(fn () => Animal::living()->where('gender', 'female')->pluck('tag_no', 'id'))
                ->live()
                ->searchable()
                ->required(),
            Select::make('breeding_record_id')
                ->label(__('Breeding Record'))
                ->options(fn (Get $get) => $get('animal_id')
                    ? BreedingRecord::where('animal_id', $get('animal_id'))->get()->pluck('date', 'id')
                    : []),
            DatePicker::make('check_date')->label(__('Check Date'))->default(now())->required(),
            Select::make('result')->label(__('Result'))->options(PregnancyCheck::results())->default('pregnant')->required(),
            TextInput::make('checked_by')->label(__('Checked By'))->maxLength(120),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('check_date')->label(__('Check Date'))->date()->sortable(),
                TextColumn::make('animal.tag_no')->label(__('Animal'))->badge()->color('primary')->searchable(),
                TextColumn::make('result')
                    ->label(__('Result'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => PregnancyCheck::results()[$state] ?? $state)
                    ->color(fn (string $state): string => $state === 'pregnant' ? 'success' : ($state === 'not_pregnant' ? 'danger' : 'warning')),
                TextColumn::make('checked_by')->label(__('Checked By'))->placeholder('-'),
            ])
            ->defaultSort('check_date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePregnancyChecks::route('/')];
    }
}
