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
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PurchaseResource extends Resource
{
    protected static ?string $model = Purchase::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'invoice_no';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Feed & Inventory');
    }

    public static function getNavigationLabel(): string
    {
        return __('Feed & Medicine Purchases');
    }

    public static function getModelLabel(): string
    {
        return __('Purchase');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Feed & Medicine Purchases');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Purchase Invoice'))
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('invoice_no')->label(__('Invoice No.'))->placeholder(__('Auto generated if empty'))->unique(ignoreRecord: true),
                    Select::make('supplier_id')->label(__('Supplier'))->relationship('supplier', 'name')->searchable()->preload(),
                    DatePicker::make('purchase_date')->label(__('Date'))->default(now())->required(),
                    TextInput::make('other_cost')->label(__('Transport / Other Cost'))->numeric()->prefix('৳')->default(0),
                    TextInput::make('paid_amount')->label(__('Paid Amount'))->numeric()->prefix('৳')->default(0),
                    Select::make('account_id')->label(__('Paid From Account'))->relationship('account', 'name')->preload(),
                    Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
                ]),
            Section::make(__('Items'))
                ->columnSpanFull()
                ->schema([
                    Repeater::make('items')
                        ->label(__('Items'))
                        ->relationship()
                        ->columns(4)
                        ->schema([
                            Select::make('item_id')
                                ->label(__('Item'))
                                ->options(fn () => Item::query()->where('is_active', true)->pluck('name', 'id'))
                                ->searchable()
                                ->required(),
                            TextInput::make('qty')->label(__('Qty'))->numeric()->minValue(0.001)->required(),
                            TextInput::make('unit_price')->label(__('Unit Price'))->numeric()->prefix('৳')->required(),
                            DatePicker::make('expiry_date')->label(__('Expiry Date')),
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
                TextColumn::make('invoice_no')->label(__('Invoice No.'))->badge()->color('primary')->searchable()->sortable(),
                TextColumn::make('supplier.name')->label(__('Supplier'))->placeholder('-')->searchable(),
                TextColumn::make('purchase_date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('total_amount')->label(__('Total'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
                TextColumn::make('paid_amount')->label(__('Paid'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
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
