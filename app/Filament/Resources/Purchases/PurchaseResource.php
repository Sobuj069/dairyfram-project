<?php

namespace App\Filament\Resources\Purchases;

use App\Filament\Resources\Purchases\Pages\CreatePurchase;
use App\Filament\Resources\Purchases\Pages\EditPurchase;
use App\Filament\Resources\Purchases\Pages\ListPurchases;
use App\Models\Item;
use App\Models\Purchase;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PurchaseResource extends Resource
{
    protected static ?string $model = Purchase::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Feed & Inventory';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Feed & Medicine Purchases';

    protected static ?string $recordTitleAttribute = 'invoice_no';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Purchase Invoice (খাবার / ওষুধ ক্রয়)')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('invoice_no')->placeholder('Auto generated')->unique(ignoreRecord: true),
                    Select::make('supplier_id')->relationship('supplier', 'name')->searchable()->preload(),
                    DatePicker::make('purchase_date')->default(now())->required(),
                    TextInput::make('other_cost')->label('Transport / Other Cost')->numeric()->prefix('৳')->default(0),
                    TextInput::make('paid_amount')->numeric()->prefix('৳')->default(0),
                    Select::make('account_id')->label('Paid From Account')->relationship('account', 'name')->preload(),
                    Textarea::make('notes')->columnSpanFull(),
                ]),
            Section::make('Items')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('items')
                        ->relationship()
                        ->columns(4)
                        ->schema([
                            Select::make('item_id')
                                ->label('Item')
                                ->options(fn () => Item::query()->where('is_active', true)->pluck('name', 'id'))
                                ->searchable()
                                ->required(),
                            TextInput::make('qty')->numeric()->minValue(0.001)->required(),
                            TextInput::make('unit_price')->numeric()->prefix('৳')->required(),
                            DatePicker::make('expiry_date'),
                        ])
                        ->minItems(1)
                        ->defaultItems(1),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_no')->searchable()->sortable(),
                TextColumn::make('supplier.name')->label('Supplier')->default('-'),
                TextColumn::make('purchase_date')->date()->sortable(),
                TextColumn::make('total_amount')->money('BDT')->sortable(),
                TextColumn::make('paid_amount')->money('BDT')->sortable(),
            ])
            ->defaultSort('purchase_date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPurchases::route('/'),
            'create' => CreatePurchase::route('/create'),
            'edit' => EditPurchase::route('/{record}/edit'),
        ];
    }
}
