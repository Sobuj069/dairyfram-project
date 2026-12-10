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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Finance';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Payments (বাকি আদায়/পরিশোধ)';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('party_type')
                ->options(['customer' => 'Customer (পাওনা আদায়)', 'supplier' => 'Supplier (বাকি পরিশোধ)'])
                ->default('customer')
                ->live()
                ->required(),
            Select::make('party_id')
                ->label('Party')
                ->options(fn (Get $get) => $get('party_type') === 'supplier'
                    ? Supplier::pluck('name', 'id')
                    : Customer::pluck('name', 'id'))
                ->searchable()
                ->required(),
            Select::make('reference_type')
                ->label('Invoice Type (optional)')
                ->options(fn (Get $get) => $get('party_type') === 'supplier'
                    ? [Purchase::class => 'Feed/Medicine Purchase', AnimalPurchase::class => 'Animal Purchase']
                    : [Sale::class => 'Sale Invoice'])
                ->live(),
            Select::make('reference_id')
                ->label('Invoice')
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
            Select::make('account_id')->relationship('account', 'name')->preload()->required(),
            DatePicker::make('date')->default(now())->required(),
            TextInput::make('amount')->numeric()->prefix('৳')->minValue(0.01)->required(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('payment_no')->searchable(),
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('party_type')->badge(),
                TextColumn::make('party_id')->label('Party')->formatStateUsing(fn (Payment $record): string => $record->partyName()),
                TextColumn::make('direction')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'in' ? 'success' : 'danger'),
                TextColumn::make('account.name')->label('Account'),
                TextColumn::make('amount')->money('BDT')->sortable(),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePayments::route('/')];
    }
}
