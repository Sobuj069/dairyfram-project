<?php

namespace App\Filament\Resources\FeedMixLogs;

use App\Filament\Resources\FeedMixLogs\Pages\ManageFeedMixLogs;
use App\Models\FeedMixLog;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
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

class FeedMixLogResource extends Resource
{
    protected static ?string $model = FeedMixLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPathRoundedSquare;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Feed & Inventory');
    }

    public static function getNavigationLabel(): string
    {
        return __('Feed Mixing');
    }

    public static function getModelLabel(): string
    {
        return __('Feed Mix');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Feed Mixing');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::INVENTORY_FEED);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('feed_formula_id')->label(__('Formula'))->relationship('formula', 'name')->required(),
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            TextInput::make('total_qty')->label(__('Mix Quantity (kg)'))->numeric()->minValue(0.01)->required(),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('formula.name')->label(__('Formula'))->searchable(),
                TextColumn::make('total_qty')->label(__('Qty'))->numeric(2)->alignEnd(),
                TextColumn::make('unit_cost')->label(__('Cost / Unit'))->money('BDT')->alignEnd(),
                TextColumn::make('total_cost')->label(__('Total Cost'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageFeedMixLogs::route('/')];
    }
}
