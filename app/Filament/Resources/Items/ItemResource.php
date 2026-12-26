<?php

namespace App\Filament\Resources\Items;

use App\Filament\Resources\Items\Pages\CreateItem;
use App\Filament\Resources\Items\Pages\EditItem;
use App\Filament\Resources\Items\Pages\ListItems;
use App\Models\Item;
use App\Models\Unit;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ItemResource extends Resource
{
    protected static ?string $model = Item::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Feed & Inventory');
    }

    public static function getNavigationLabel(): string
    {
        return __('Items & Stock');
    }

    public static function getModelLabel(): string
    {
        return __('Item');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Items & Stock');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::INVENTORY_FEED);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Inventory Item'))
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    ...self::baseFields(),
                    TextInput::make('current_stock')->label(__('Current Stock'))->numeric()->default(0)->helperText(__('Updates automatically on purchase and usage')),
                    TextInput::make('avg_cost')->label(__('Avg Cost / Unit'))->numeric()->prefix('৳')->default(0),
                    DatePicker::make('expiry_date')->label(__('Expiry Date')),
                    Toggle::make('is_active')->label(__('Active'))->default(true)->inline(false),
                    Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
                ]),
        ]);
    }

    /**
     * Compact schema used inside inline "+ Add Item" modals.
     *
     * @return array<int, Component>
     */
    public static function quickFields(): array
    {
        return [
            Grid::make(2)->schema(self::baseFields()),
        ];
    }

    /**
     * Shared core item fields for full and inline forms.
     *
     * @return array<int, Component>
     */
    private static function baseFields(): array
    {
        return [
            TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
            TextInput::make('sku')->label(__('SKU'))->unique(ignoreRecord: true)->maxLength(80),
            Select::make('type')->label(__('Type'))->options(Item::types())->default(Item::TYPE_FEED)->required(),
            Select::make('unit_id')
                ->label(__('Unit'))
                ->options(fn () => Unit::orderBy('name')->pluck('name', 'id'))
                ->searchable()
                ->preload()
                ->required(),
            TextInput::make('reorder_level')->label(__('Low Stock Alert Level'))->numeric()->default(0),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Name'))->searchable()->sortable(),
                TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Item::TYPE_FEED => 'success',
                        Item::TYPE_MEDICINE => 'warning',
                        Item::TYPE_EQUIPMENT => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => Item::types()[$state] ?? $state),
                TextColumn::make('current_stock')
                    ->label(__('Stock'))
                    ->formatStateUsing(fn (Item $record): string => number_format((float) $record->current_stock, 2).' '.($record->unit?->short_name ?? ''))
                    ->color(fn (Item $record): string => $record->reorder_level > 0 && $record->current_stock <= $record->reorder_level ? 'danger' : 'success')
                    ->badge()
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('avg_cost')->label(__('Avg Cost'))->money('BDT')->alignEnd()->sortable(),
                TextColumn::make('reorder_level')->label(__('Alert At'))->alignEnd(),
                TextColumn::make('expiry_date')->label(__('Expiry'))->date()->placeholder('-'),
                IconColumn::make('is_active')->label(__('Active'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')->label(__('Type'))->options(Item::types()),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListItems::route('/'),
            'create' => CreateItem::route('/create'),
            'edit' => EditItem::route('/{record}/edit'),
        ];
    }
}
