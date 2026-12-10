<?php

namespace App\Filament\Resources\EggRecords;

use App\Filament\Resources\EggRecords\Pages\ManageEggRecords;
use App\Models\Batch;
use App\Models\EggRecord;
use App\Models\FarmSetting;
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

class EggRecordResource extends Resource
{
    protected static ?string $model = EggRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSun;

    protected static ?int $navigationSort = 8;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Breeding & Production');
    }

    public static function getNavigationLabel(): string
    {
        return __('Egg Collection');
    }

    public static function getModelLabel(): string
    {
        return __('Egg Record');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Egg Collection');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('batch_id')
                ->label(__('Poultry / Duck Batch'))
                ->options(fn () => Batch::where('status', Batch::STATUS_RUNNING)->pluck('batch_no', 'id'))
                ->searchable()
                ->required(),
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            TextInput::make('good_qty')->label(__('Good Eggs'))->numeric()->default(0)->required(),
            TextInput::make('broken_qty')->label(__('Broken Eggs'))->numeric()->default(0)->required(),
            TextInput::make('estimated_rate')
                ->label(__('Est. Rate / Egg'))
                ->numeric()
                ->prefix('৳')
                ->default(fn () => FarmSetting::current()->default_egg_price),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('batch.batch_no')->label(__('Batch'))->badge()->color('primary')->searchable(),
                TextColumn::make('good_qty')->label(__('Good'))->badge()->color('success')->alignEnd()->summarize(Sum::make()),
                TextColumn::make('broken_qty')->label(__('Broken'))->badge()->color('danger')->alignEnd()->summarize(Sum::make()),
                TextColumn::make('total_qty')->label(__('Total'))->weight('bold')->alignEnd()->summarize(Sum::make()),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageEggRecords::route('/')];
    }
}
