<?php

namespace App\Filament\Resources\MilkRecords;

use App\Filament\Resources\MilkRecords\Pages\ManageMilkRecords;
use App\Models\Animal;
use App\Models\FarmSetting;
use App\Models\MilkRecord;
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

class MilkRecordResource extends Resource
{
    protected static ?string $model = MilkRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Breeding & Production');
    }

    public static function getNavigationLabel(): string
    {
        return __('Milk Records');
    }

    public static function getModelLabel(): string
    {
        return __('Milk Record');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Milk Records');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('animal_id')
                ->label(__('Milking Animal'))
                ->options(fn () => Animal::living()->where('gender', 'female')->pluck('tag_no', 'id'))
                ->searchable()
                ->required(),
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            TextInput::make('morning_qty')->label(__('Morning (L)'))->numeric()->default(0)->required(),
            TextInput::make('evening_qty')->label(__('Evening (L)'))->numeric()->default(0)->required(),
            TextInput::make('fat_percent')->label(__('Fat %'))->numeric(),
            TextInput::make('estimated_rate')
                ->label(__('Est. Rate / L'))
                ->numeric()
                ->prefix('৳')
                ->default(fn () => FarmSetting::current()->default_milk_price),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('animal.tag_no')->label(__('Animal'))->badge()->color('primary')->searchable(),
                TextColumn::make('morning_qty')->label(__('Morning'))->suffix(' L')->alignEnd(),
                TextColumn::make('evening_qty')->label(__('Evening'))->suffix(' L')->alignEnd(),
                TextColumn::make('total_qty')->label(__('Total'))->suffix(' L')->badge()->color('info')->alignEnd()->summarize(Sum::make()->suffix(' L'))->sortable(),
                TextColumn::make('estimated_rate')->label(__('Est. Rate'))->money('BDT')->alignEnd(),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMilkRecords::route('/')];
    }
}
