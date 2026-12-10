<?php

namespace App\Filament\Resources\Payments;

use App\Filament\Resources\Payments\Pages\ManagePayments;
use App\Models\AnimalPurchase;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Sales & Finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('Payments');
    }

    public static function getModelLabel(): string
    {
        return __('Payment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Payments');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('party_type')
                ->label(__('Party Type'))
                ->options(['customer' => __('Customer (Receipt)'), 'supplier' => __('Supplier (Payment)')])
                ->default('customer')
                ->live()
                ->required(),
            Select::make('party_id')
                ->label(__('Party'))
                ->options(fn (Get $get) => $get('party_type') === 'supplier'
                    ? Supplier::pluck('name', 'id')
                    : Customer::pluck('name', 'id'))
                ->searchable()
                ->required(),
            Select::make('reference_type')
                ->label(__('Invoice Type (optional)'))
                ->options(fn (Get $get) => $get('party_type') === 'supplier'
                    ? [Purchase::class => __('Feed & Medicine Purchase'), AnimalPurchase::class => __('Animal Purchase')]
                    : [Sale::class => __('Sale Invoice')])
                ->live(),
            Select::make('reference_id')
                ->label(__('Invoice'))
                ->options(function (Get $get): array {
                    $type = $get('reference_type');
                    $partyId = $get('party_id');
                    if (! $type) {
                        return [];
                    }

                    return match ($type) {
                        Sale::class => Sale::when($partyId, fn ($q) => $q->where('customer_id', $partyId))
                            ->where('payment_status', '!=', 'paid')
                            ->pluck('invoice_no', 'id')
                            ->all(),
                        Purchase::class => Purchase::when($partyId, fn ($q) => $q->where('supplier_id', $partyId))
                            ->whereColumn('paid_amount', '<', 'total_amount')
                            ->pluck('invoice_no', 'id')
                            ->all(),
                        AnimalPurchase::class => AnimalPurchase::when($partyId, fn ($q) => $q->where('supplier_id', $partyId))
                            ->whereColumn('paid_amount', '<', 'total_amount')
                            ->pluck('invoice_no', 'id')
                            ->all(),
                        default => [],
                    };
                }),
            Select::make('account_id')->label(__('Account'))->relationship('account', 'name')->preload()->required(),
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            TextInput::make('amount')->label(__('Amount'))->numeric()->prefix('৳')->minValue(0.01)->required(),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('payment_no')->label(__('Payment No.'))->badge()->color('primary')->searchable(),
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('party_type')->label(__('Party Type'))->badge()->formatStateUsing(fn (string $state): string => __(ucfirst($state))),
                TextColumn::make('party_id')->label(__('Party'))->formatStateUsing(fn (Payment $record): string => $record->partyName()),
                TextColumn::make('direction')
                    ->label(__('Direction'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'in' ? __('IN') : __('OUT'))
                    ->color(fn (string $state): string => $state === 'in' ? 'success' : 'danger'),
                TextColumn::make('account.name')->label(__('Account'))->badge()->color('info'),
                TextColumn::make('amount')->label(__('Amount'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePayments::route('/')];
    }
}
