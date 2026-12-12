<?php

namespace App\Filament\Pages;

use App\Models\Account;
use App\Models\Customer;
use App\Models\FarmSetting;
use App\Models\MilkDelivery;
use App\Models\Sale;
use App\Services\MonthlyMilkBillingService;
use App\Services\SmsService;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class DailyMilkBilling extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.daily-milk-billing';

    public string $date = '';

    public int $month = 1;

    public int $year = 2026;

    public bool $showAllCustomers = false;

    /**
     * @var array<int, array{customer_id: int, name: string, phone: string, morning_qty: float|string, evening_qty: float|string, rate_per_litre: float|string, billed: bool}>
     */
    public array $rows = [];

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Sales & Finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('Daily Milk & Billing');
    }

    public function getTitle(): string
    {
        return __('Daily Milk Buyers & Monthly Billing');
    }

    public static function canAccess(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public function mount(): void
    {
        $this->date = now()->toDateString();
        $this->month = (int) now()->format('n');
        $this->year = (int) now()->format('Y');
        $this->loadRows();
    }

    public function updatedDate(): void
    {
        $this->loadRows();
    }

    public function updatedShowAllCustomers(): void
    {
        $this->loadRows();
    }

    public function loadRows(): void
    {
        $defaultRate = (float) FarmSetting::current()->default_milk_price;

        $query = Customer::query()->where('is_active', true)->orderBy('name');
        if (! $this->showAllCustomers) {
            $milkBuyersExist = Customer::query()->where('is_active', true)->where('type', 'milk_daily')->exists();
            if ($milkBuyersExist) {
                $query->where('type', 'milk_daily');
            }
        }

        $customers = $query->get();
        $existing = MilkDelivery::query()
            ->where('date', $this->date)
            ->get()
            ->keyBy('customer_id');

        $this->rows = $customers->map(function (Customer $customer) use ($existing, $defaultRate): array {
            $delivery = $existing->get($customer->id);

            return [
                'customer_id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone ?? '-',
                'morning_qty' => $delivery ? (float) $delivery->morning_qty : 0,
                'evening_qty' => $delivery ? (float) $delivery->evening_qty : 0,
                'rate_per_litre' => $delivery ? (float) $delivery->rate_per_litre : $defaultRate,
                'billed' => $delivery?->sale_id !== null,
            ];
        })->values()->all();
    }

    public function saveDeliveries(): void
    {
        $saved = 0;

        foreach ($this->rows as $row) {
            if ($row['billed'] ?? false) {
                continue;
            }

            $morning = max(0.0, (float) ($row['morning_qty'] ?? 0));
            $evening = max(0.0, (float) ($row['evening_qty'] ?? 0));
            $rate = max(0.0, (float) ($row['rate_per_litre'] ?? 0));

            if ($morning <= 0 && $evening <= 0) {
                continue;
            }

            MilkDelivery::updateOrCreate(
                ['customer_id' => $row['customer_id'], 'date' => $this->date],
                [
                    'morning_qty' => $morning,
                    'evening_qty' => $evening,
                    'rate_per_litre' => $rate,
                ]
            );
            $saved++;
        }

        Notification::make()
            ->title(__('Saved :count milk delivery record(s) for :date', ['count' => $saved, 'date' => $this->date]))
            ->success()
            ->send();

        $this->loadRows();
    }

    public function generateCustomerBill(int $customerId): void
    {
        $sale = app(MonthlyMilkBillingService::class)->generateMonthlyBill($customerId, $this->month, $this->year);

        if ($sale === null) {
            Notification::make()->title(__('No unbilled deliveries found for this customer'))->warning()->send();

            return;
        }

        Notification::make()
            ->title(__('Generated invoice :invoice', ['invoice' => $sale->invoice_no]))
            ->success()
            ->send();

        $this->loadRows();
    }

    public function sendInvoiceSms(int $saleId): void
    {
        $sale = Sale::with('customer')->find($saleId);
        if (! $sale) {
            return;
        }

        $log = app(SmsService::class)->sendMonthlyMilkBillSms($sale);
        if (! $log) {
            Notification::make()->title(__('Customer has no phone number'))->warning()->send();

            return;
        }

        Notification::make()
            ->title(__('SMS status: :status', ['status' => $log->status]))
            ->success()
            ->send();
    }

    public function generateAllBills(): void
    {
        $count = app(MonthlyMilkBillingService::class)->generateAllMonthlyBills($this->month, $this->year);

        Notification::make()
            ->title(__('Generated :count monthly milk invoice(s)', ['count' => $count]))
            ->success()
            ->send();

        $this->loadRows();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getUnbilledSummary(): Collection
    {
        return app(MonthlyMilkBillingService::class)->unbilledSummary($this->month, $this->year);
    }

    /**
     * @return Collection<int, Sale>
     */
    public function getGeneratedBills(): Collection
    {
        return Sale::query()
            ->with('customer')
            ->where('sale_category', 'milk')
            ->whereYear('sale_date', $this->year)
            ->whereMonth('sale_date', $this->month)
            ->whereHas('items', fn ($q) => $q->where('description', 'like', 'Daily Milk Supply%'))
            ->latest('id')
            ->limit(20)
            ->get();
    }

    /**
     * @return Collection<int, string>
     */
    public function getAccounts(): Collection
    {
        return Account::where('is_active', true)->pluck('name', 'id');
    }
}
