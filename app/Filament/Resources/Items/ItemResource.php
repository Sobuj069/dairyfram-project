<?php

namespace App\Filament\Resources\Items;

use App\Filament\Resources\Items\Pages\CreateItem;
use App\Filament\Resources\Items\Pages\EditItem;
use App\Filament\Resources\Items\Pages\ListItems;
use App\Models\Item;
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

    protected static string|UnitEnum|null $navigationGroup = 'Feed & Inventory';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Items & Stock';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::INVENTORY_FEED);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Inventory Item (খাবার / ওষুধ / যন্ত্রপাতি)')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('sku')->unique(ignoreRecord: true)->maxLength(80),
                    Select::make('type')->options(Item::types())->default(Item::TYPE_FEED)->required(),
                    Select::make('unit_id')->label('Unit')->relationship('unit', 'name')->preload()->required(),
                    TextInput::make('current_stock')->numeric()->default(0)->helperText('ক্রয়/বিতরণ হলে অটো আপডেট হবে'),
                    TextInput::make('avg_cost')->label('Avg Cost / Unit')->numeric()->prefix('৳')->default(0),
                    TextInput::make('reorder_level')->label('Low Stock Alert Level')->numeric()->default(0),
                    DatePicker::make('expiry_date'),
                    Toggle::make('is_active')->default(true)->inline(false),
                    Textarea::make('notes')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Item::types()[$state] ?? $state),
                TextColumn::make('current_stock')
                    ->label('Stock')
                    ->formatStateUsing(fn (Item $record): string => number_format((float) $record->current_stock, 2).' '.($record->unit?->short_name ?? ''))
                    ->color(fn (Item $record): string => $record->reorder_level > 0 && $record->current_stock <= $record->reorder_level ? 'danger' : 'success')
                    ->sortable(),
                TextColumn::make('avg_cost')->money('BDT')->sortable(),
                TextColumn::make('reorder_level')->label('Alert At'),
                TextColumn::make('expiry_date')->date()->default('-'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')->options(Item::types()),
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
