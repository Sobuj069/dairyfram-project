<?php

namespace App\Filament\Resources\MilkUsages;

use App\Filament\Resources\MilkUsages\Pages\ManageMilkUsages;
use App\Models\MilkUsage;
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

class MilkUsageResource extends Resource
{
    protected static ?string $model = MilkUsage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Breeding & Production');
    }

    public static function getNavigationLabel(): string
    {
        return __('Milk Usage');
    }

    public static function getModelLabel(): string
    {
        return __('Milk Usage');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Milk Usage');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            Select::make('usage_type')->label(__('Usage Type'))->options(MilkUsage::usageTypes())->default('calf_feeding')->required(),
            TextInput::make('qty')->label(__('Litres'))->numeric()->suffix('L')->minValue(0.01)->required(),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('usage_type')
                    ->label(__('Usage Type'))
                    ->badge()
                    ->color('warning')
                    ->formatStateUsing(fn (string $state): string => MilkUsage::usageTypes()[$state] ?? $state),
                TextColumn::make('qty')->label(__('Qty'))->suffix(' L')->alignEnd()->summarize(Sum::make()->suffix(' L'))->sortable(),
                TextColumn::make('notes')->label(__('Notes'))->limit(40)->placeholder('-'),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMilkUsages::route('/')];
    }
}
