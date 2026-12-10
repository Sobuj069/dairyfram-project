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
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class BreedingRecordResource extends Resource
{
    protected static ?string $model = BreedingRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Breeding & Production');
    }

    public static function getNavigationLabel(): string
    {
        return __('Breeding / AI');
    }

    public static function getModelLabel(): string
    {
        return __('Breeding Record');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Breeding / AI');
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
            Select::make('method')->label(__('Method'))->options(BreedingRecord::methods())->default('ai')->required(),
            Select::make('sire_id')
                ->label(__('Bull / Sire (if natural)'))
                ->options(fn () => Animal::living()->where('gender', 'male')->pluck('tag_no', 'id'))
                ->searchable(),
            TextInput::make('semen_breed')->label(__('Semen Breed'))->maxLength(120),
            TextInput::make('semen_code')->label(__('Semen Code'))->maxLength(120),
            TextInput::make('technician')->label(__('Technician'))->maxLength(120),
            TextInput::make('cost')->label(__('Cost'))->numeric()->prefix('৳')->default(0),
            DatePicker::make('expected_calving_date')->label(__('Expected Birth Date'))->helperText(__('Leave empty to calculate automatically')),
            Select::make('status')->label(__('Status'))->options(BreedingRecord::statuses())->default('pending')->required(),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('animal.tag_no')->label(__('Animal'))->badge()->color('primary')->searchable(),
                TextColumn::make('method')->label(__('Method'))->badge()->color('info')->formatStateUsing(fn (string $state): string => BreedingRecord::methods()[$state] ?? $state),
                TextColumn::make('semen_breed')->label(__('Semen Breed'))->placeholder('-'),
                TextColumn::make('expected_calving_date')->label(__('Expected Birth'))->date()->sortable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => BreedingRecord::statuses()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'pregnant', 'calved' => 'success',
                        'failed' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('cost')->label(__('Cost'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT')),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBreedingRecords::route('/')];
    }
}
