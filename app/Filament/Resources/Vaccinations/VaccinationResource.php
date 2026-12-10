<?php

namespace App\Filament\Resources\Vaccinations;

use App\Filament\Resources\Vaccinations\Pages\ManageVaccinations;
use App\Models\Animal;
use App\Models\Batch;
use App\Models\Item;
use App\Models\Vaccination;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\MorphToSelect\Type;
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

class VaccinationResource extends Resource
{
    protected static ?string $model = Vaccination::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Health');
    }

    public static function getNavigationLabel(): string
    {
        return __('Vaccinations');
    }

    public static function getModelLabel(): string
    {
        return __('Vaccination');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Vaccinations');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::HEALTH);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('vaccine_id')->label(__('Vaccine'))->relationship('vaccine', 'name')->searchable()->preload()->required(),
            MorphToSelect::make('target')
                ->label(__('Animal / Batch'))
                ->types([
                    Type::make(Animal::class)->label(__('Animal'))->titleAttribute('tag_no'),
                    Type::make(Batch::class)->label(__('Batch'))->titleAttribute('batch_no'),
                ])
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
            Select::make('item_id')
                ->label(__('Vaccine Stock Item'))
                ->options(fn () => Item::where('type', Item::TYPE_MEDICINE)->pluck('name', 'id'))
                ->searchable(),
            TextInput::make('qty_used')->label(__('Qty Used'))->numeric()->default(0),
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            DatePicker::make('next_due_date')->label(__('Next Due Date')),
            TextInput::make('cost')->label(__('Cost'))->numeric()->prefix('৳')->default(0),
            TextInput::make('administered_by')->label(__('Administered By'))->maxLength(255),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('vaccine.name')->label(__('Vaccine'))->searchable(),
                TextColumn::make('target_id')
                    ->label(__('Target'))
                    ->badge()
                    ->color('primary')
                    ->formatStateUsing(fn (Vaccination $record): string => $record->target?->display_name ?? '-'),
                TextColumn::make('next_due_date')->label(__('Next Due Date'))->date()->badge()->color('warning')->placeholder('-'),
                TextColumn::make('cost')->label(__('Cost'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT')),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVaccinations::route('/')];
    }
}
