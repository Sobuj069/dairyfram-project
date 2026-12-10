<?php

namespace App\Filament\Resources\Sales;

use App\Filament\Resources\Sales\Pages\CreateSale;
use App\Filament\Resources\Sales\Pages\EditSale;
use App\Filament\Resources\Sales\Pages\ListSales;
use App\Models\Animal;
use App\Models\Batch;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class SaleResource extends Resource
{
    protected static ?string $model = Sale::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'invoice_no';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Sales & Finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('Sales');
    }

    public static function getModelLabel(): string
    {
        return __('Sale');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Sales');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Sale Invoice'))
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('invoice_no')->label(__('Invoice No.'))->placeholder(__('Auto generated if empty'))->unique(ignoreRecord: true),
                    Select::make('customer_id')->label(__('Customer'))->relationship('customer', 'name')->searchable()->preload()->placeholder(__('Walk-in Customer')),
                    DatePicker::make('sale_date')->label(__('Date'))->default(now())->required(),
                    Select::make('sale_category')->label(__('Category'))->options(Sale::categories())->default('milk')->required(),
                    TextInput::make('discount')->label(__('Discount'))->numeric()->prefix('৳')->default(0),
                    TextInput::make('paid_amount')->label(__('Paid Amount'))->numeric()->prefix('৳')->default(0),
                    Select::make('account_id')->label(__('Received To Account'))->relationship('account', 'name')->preload(),
                    Textarea::make('notes')->label(__('Notes'))->columnSpan(2),
                ]),
            Section::make(__('Sale Items'))
                ->columnSpanFull()
                ->schema([
                    Repeater::make('items')
                        ->label(__('Items'))
                        ->relationship()
                        ->columns(4)
                        ->schema([
                            Select::make('item_type')
                                ->label(__('Item Type'))
                                ->options(SaleItem::itemTypes())
                                ->default('milk')
                                ->live()
                                ->required(),
                            Select::make('sellable_id')
                                ->label(__('Select Animal / Batch'))
                                ->options(function (Get $get): array {
                                    return match ($get('item_type')) {
                                        'animal' => Animal::living()->pluck('tag_no', 'id')->all(),
                                        'batch' => Batch::where('status', Batch::STATUS_RUNNING)->pluck('batch_no', 'id')->all(),
                                        default => [],
                                    };
                                })
                                ->searchable()
                                ->visible(fn (Get $get): bool => in_array($get('item_type'), ['animal', 'batch'], true))
                                ->required(fn (Get $get): bool => in_array($get('item_type'), ['animal', 'batch'], true)),
                            TextInput::make('description')->label(__('Description'))->required()->placeholder('Cow Milk / Broiler / Cow TAG-001'),
                            TextInput::make('qty')->label(__('Qty'))->numeric()->default(1)->minValue(0.001)->required(),
                            TextInput::make('unit')->label(__('Unit'))->default('L')->required(),
                            TextInput::make('unit_price')->label(__('Unit Price'))->numeric()->prefix('৳')->required(),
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
                TextColumn::make('sale_date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('customer.name')->label(__('Customer'))->placeholder(__('Walk-in Customer'))->searchable(),
                TextColumn::make('sale_category')
                    ->label(__('Category'))
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (string $state): string => Sale::categories()[$state] ?? $state),
                TextColumn::make('total_amount')->label(__('Total'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
                TextColumn::make('paid_amount')->label(__('Paid'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT')),
                TextColumn::make('payment_status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Sale::paymentStatuses()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'partial' => 'warning',
                        default => 'danger',
                    }),
            ])
            ->filters([
                SelectFilter::make('sale_category')->label(__('Category'))->options(Sale::categories()),
                SelectFilter::make('payment_status')->label(__('Status'))->options(Sale::paymentStatuses()),
            ])
            ->defaultSort('sale_date', 'desc')
            ->recordActions([
                Action::make('pdf')
                    ->label(__('Invoice PDF'))
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->url(fn (Sale $record): string => route('sales.invoice', $record))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSales::route('/'),
            'create' => CreateSale::route('/create'),
            'edit' => EditSale::route('/{record}/edit'),
        ];
    }
}
