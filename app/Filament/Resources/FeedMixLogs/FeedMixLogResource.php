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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class FeedMixLogResource extends Resource
{
    protected static ?string $model = FeedMixLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPathRoundedSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Feed & Inventory';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Feed Mixing';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::INVENTORY_FEED);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('feed_formula_id')->label('Formula')->relationship('formula', 'name')->required(),
            DatePicker::make('date')->default(now())->required(),
            TextInput::make('total_qty')->label('Mix Quantity (kg)')->numeric()->minValue(0.01)->required(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('formula.name')->label('Formula')->searchable(),
                TextColumn::make('total_qty')->label('Qty')->numeric(2),
                TextColumn::make('unit_cost')->label('Cost / Unit')->money('BDT'),
                TextColumn::make('total_cost')->money('BDT')->sortable(),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageFeedMixLogs::route('/')];
    }
}
