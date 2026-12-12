<?php

namespace App\Services;

use App\Models\FarmSetting;
use App\Models\MilkDelivery;
use App\Models\Sale;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MonthlyMilkBillingService
{
    /**
     * Summarize unbilled daily milk deliveries per customer for the given month.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function unbilledSummary(int $month, int $year): Collection
    {
        $deliveries = MilkDelivery::query()
            ->with('customer')
            ->whereNull('sale_id')
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderBy('date')
            ->get()
            ->groupBy('customer_id');

        return $deliveries->map(function (Collection $rows, int $customerId): array {
            $customer = $rows->first()?->customer;
            $totalQty = round((float) $rows->sum('total_qty'), 2);
            $totalAmount = round((float) $rows->sum('total_amount'), 2);

            return [
                'customer_id' => $customerId,
                'customer_name' => $customer?->name ?? __('Customer'),
                'customer_phone' => $customer?->phone ?? '-',
                'days' => $rows->count(),
                'total_qty' => $totalQty,
                'avg_rate' => $totalQty > 0 ? round($totalAmount / $totalQty, 2) : 0.0,
                'total_amount' => $totalAmount,
            ];
        })->values();
    }

    /**
     * Generate a monthly milk Sale invoice for all unbilled deliveries of a customer.
     */
    public function generateMonthlyBill(
        int $customerId,
        int $month,
        int $year,
        float $discount = 0.0,
        float $paidAmount = 0.0,
        ?int $accountId = null,
        ?bool $sendSms = null
    ): ?Sale {
        return DB::transaction(function () use ($customerId, $month, $year, $discount, $paidAmount, $accountId): ?Sale {
            $deliveries = MilkDelivery::query()
                ->where('customer_id', $customerId)
                ->whereNull('sale_id')
                ->whereYear('date', $year)
                ->whereMonth('date', $month)
                ->orderBy('date')
                ->get();

            if ($deliveries->isEmpty()) {
                return null;
            }

            $totalQty = round((float) $deliveries->sum('total_qty'), 2);
            $totalAmount = round((float) $deliveries->sum('total_amount'), 2);

            if ($totalQty <= 0) {
                return null;
            }

            $monthEnd = Carbon::create($year, $month, 1)->endOfMonth();
            $saleDate = $monthEnd->isFuture() ? now()->toDateString() : $monthEnd->toDateString();
            $monthLabel = Carbon::create($year, $month, 1)->format('F Y');
            $avgPrice = round($totalAmount / $totalQty, 2);

            $sale = Sale::create([
                'customer_id' => $customerId,
                'sale_date' => $saleDate,
                'sale_category' => 'milk',
                'discount' => max(0.0, round($discount, 2)),
                'paid_amount' => $accountId !== null ? max(0.0, round($paidAmount, 2)) : 0.0,
                'account_id' => $accountId,
                'notes' => "Monthly Milk Bill ({$monthLabel}) — {$deliveries->count()} day(s)",
            ]);

            $sale->items()->create([
                'item_type' => 'milk',
                'description' => "Daily Milk Supply ({$monthLabel})",
                'qty' => $totalQty,
                'unit' => 'L',
                'unit_price' => $avgPrice,
                'total_price' => $totalAmount,
            ]);

            $sale->syncEffects();

            MilkDelivery::query()
                ->whereIn('id', $deliveries->pluck('id'))
                ->update(['sale_id' => $sale->id]);

            $freshSale = $sale->fresh(['customer', 'items']);
            $settings = FarmSetting::current();
            $shouldSendSms = $sendSms ?? ($settings->sms_enabled && $settings->sms_send_on_milk_bill);

            if ($shouldSendSms && $freshSale !== null) {
                app(SmsService::class)->sendMonthlyMilkBillSms($freshSale);
            }

            return $freshSale;
        });
    }

    /**
     * Generate unpaid monthly milk invoices for all buyers with unbilled deliveries.
     */
    public function generateAllMonthlyBills(int $month, int $year, ?bool $sendSms = null): int
    {
        $customerIds = MilkDelivery::query()
            ->whereNull('sale_id')
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->distinct()
            ->pluck('customer_id');

        $created = 0;
        foreach ($customerIds as $customerId) {
            if ($this->generateMonthlyBill((int) $customerId, $month, $year, sendSms: $sendSms) !== null) {
                $created++;
            }
        }

        return $created;
    }
}
