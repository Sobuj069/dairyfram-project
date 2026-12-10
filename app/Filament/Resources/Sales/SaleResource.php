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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class SaleResource extends Resource
{
    protected static ?string $model = Sale::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Finance';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'invoice_no';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Sale Invoice (বিক্রি)')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('invoice_no')->placeholder('Auto generated')->unique(ignoreRecord: true),
                    Select::make('customer_id')->relationship('customer', 'name')->searchable()->preload()->placeholder('Walk-in Customer'),
                    DatePicker::make('sale_date')->default(now())->required(),
                    Select::make('sale_category')->options(Sale::categories())->default('milk')->required(),
                    TextInput::make('discount')->numeric()->prefix('৳')->default(0),
                    TextInput::make('paid_amount')->label('Paid Amount')->numeric()->prefix('৳')->default(0),
                    Select::make('account_id')->label('Received To Account')->relationship('account', 'name')->preload(),
                    Textarea::make('notes')->columnSpan(2),
                ]),
            Section::make('Sale Items')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('items')
                        ->relationship()
                        ->columns(4)
                        ->schema([
                            Select::make('item_type')
                                ->options(SaleItem::itemTypes())
                                ->default('milk')
                                ->live()
                                ->required(),
                            Select::make('sellable_id')
                                ->label('Select Animal / Batch')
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
                            TextInput::make('description')->required()->placeholder('Cow Milk / Broiler / Cow TAG-001'),
                            TextInput::make('qty')->numeric()->default(1)->minValue(0.001)->required(),
                            TextInput::make('unit')->default('L')->required(),
                            TextInput::make('unit_price')->numeric()->prefix('৳')->required(),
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
                TextColumn::make('sale_date')->date()->sortable(),
                TextColumn::make('customer.name')->default('Walk-in')->searchable(),
                TextColumn::make('sale_category')->badge(),
                TextColumn::make('total_amount')->money('BDT')->sortable(),
                TextColumn::make('paid_amount')->money('BDT'),
                TextColumn::make('payment_status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'partial' => 'warning',
                        default => 'danger',
                    }),
            ])
            ->filters([
                SelectFilter::make('sale_category')->options(Sale::categories()),
                SelectFilter::make('payment_status')->options(Sale::paymentStatuses()),
            ])
            ->defaultSort('sale_date', 'desc')
            ->recordActions([
                Action::make('pdf')
                    ->label('Invoice PDF')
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
