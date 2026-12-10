<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Animal;
use App\Models\AnimalType;
use App\Models\Batch;
use App\Models\CostEntry;
use App\Models\Customer;
use App\Models\EggRecord;
use App\Models\MilkRecord;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function animalProfitLoss(?int $animalTypeId = null, ?string $status = null): Collection
    {
        $animals = Animal::query()
            ->with(['animalType', 'breed', 'shed'])
            ->when($animalTypeId, fn ($q) => $q->where('animal_type_id', $animalTypeId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('tag_no')
            ->get();

        $ids = $animals->pluck('id');
        if ($ids->isEmpty()) {
            return collect();
        }

        $costRows = CostEntry::query()
            ->where('costable_type', Animal::class)
            ->whereIn('costable_id', $ids)
            ->selectRaw('costable_id, cost_type, SUM(amount) as total')
            ->groupBy('costable_id', 'cost_type')
            ->get()
            ->groupBy('costable_id');

        $milkRows = MilkRecord::query()
            ->whereIn('animal_id', $ids)
            ->selectRaw('animal_id, SUM(total_qty) as litres, SUM(total_qty * estimated_rate) as income')
            ->groupBy('animal_id')
            ->get()
            ->keyBy('animal_id');

        $saleRows = SaleItem::query()
            ->where('sellable_type', Animal::class)
            ->whereIn('sellable_id', $ids)
            ->selectRaw('sellable_id, SUM(total_price) as income')
            ->groupBy('sellable_id')
            ->get()
            ->keyBy('sellable_id');

        return $animals->map(function (Animal $animal) use ($costRows, $milkRows, $saleRows): array {
            $costsByType = $costRows->get($animal->id, collect())->pluck('total', 'cost_type');

            $purchase = (float) ($costsByType->get(CostEntry::TYPE_PURCHASE) ?? $animal->purchase_price ?? 0);
            $feed = (float) ($costsByType->get(CostEntry::TYPE_FEED) ?? 0);
            $health = (float) ($costsByType->get(CostEntry::TYPE_MEDICINE) ?? 0) + (float) ($costsByType->get(CostEntry::TYPE_VACCINE) ?? 0);
            $breeding = (float) ($costsByType->get(CostEntry::TYPE_BREEDING) ?? 0);
            $overhead = (float) ($costsByType->get(CostEntry::TYPE_LABOR) ?? 0)
                + (float) ($costsByType->get(CostEntry::TYPE_OVERHEAD) ?? 0)
                + (float) ($costsByType->get(CostEntry::TYPE_OTHER) ?? 0);
            $totalCost = round($purchase + $feed + $health + $breeding + $overhead, 2);

            $milkLitres = (float) ($milkRows->get($animal->id)?->litres ?? 0);
            $milkIncome = round((float) ($milkRows->get($animal->id)?->income ?? 0), 2);
            $saleIncome = round((float) ($saleRows->get($animal->id)?->income ?? 0), 2);
            $totalRevenue = round($milkIncome + $saleIncome, 2);

            return [
                'id' => $animal->id,
                'tag_no' => $animal->tag_no,
                'name' => $animal->name ?? '-',
                'type' => $animal->animalType?->name ?? '-',
                'status' => $animal->status,
                'purchase' => $purchase,
                'feed' => $feed,
                'health' => $health,
                'breeding' => $breeding,
                'overhead' => $overhead,
                'total_cost' => $totalCost,
                'milk_litres' => $milkLitres,
                'milk_income' => $milkIncome,
                'sale_income' => $saleIncome,
                'total_revenue' => $totalRevenue,
                'net_profit' => round($totalRevenue - $totalCost, 2),
            ];
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function batchProfitLoss(?int $animalTypeId = null, ?string $status = null): Collection
    {
        $batches = Batch::query()
            ->with(['animalType', 'shed'])
            ->when($animalTypeId, fn ($q) => $q->where('animal_type_id', $animalTypeId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('start_date')
            ->get();

        $ids = $batches->pluck('id');
        if ($ids->isEmpty()) {
            return collect();
        }

        $costRows = CostEntry::query()
            ->where('costable_type', Batch::class)
            ->whereIn('costable_id', $ids)
            ->selectRaw('costable_id, cost_type, SUM(amount) as total')
            ->groupBy('costable_id', 'cost_type')
            ->get()
            ->groupBy('costable_id');

        $eggRows = EggRecord::query()
            ->whereIn('batch_id', $ids)
            ->selectRaw('batch_id, SUM(good_qty) as eggs, SUM(good_qty * estimated_rate) as income')
            ->groupBy('batch_id')
            ->get()
            ->keyBy('batch_id');

        $saleRows = SaleItem::query()
            ->where('sellable_type', Batch::class)
            ->whereIn('sellable_id', $ids)
            ->selectRaw('sellable_id, SUM(total_price) as income')
            ->groupBy('sellable_id')
            ->get()
            ->keyBy('sellable_id');

        return $batches->map(function (Batch $batch) use ($costRows, $eggRows, $saleRows): array {
            $costsByType = $costRows->get($batch->id, collect())->pluck('total', 'cost_type');

            $purchase = (float) ($costsByType->get(CostEntry::TYPE_PURCHASE) ?? $batch->total_cost ?? 0);
            $feed = (float) ($costsByType->get(CostEntry::TYPE_FEED) ?? 0);
            $health = (float) ($costsByType->get(CostEntry::TYPE_MEDICINE) ?? 0) + (float) ($costsByType->get(CostEntry::TYPE_VACCINE) ?? 0);
            $overhead = (float) ($costsByType->get(CostEntry::TYPE_LABOR) ?? 0)
                + (float) ($costsByType->get(CostEntry::TYPE_OVERHEAD) ?? 0)
                + (float) ($costsByType->get(CostEntry::TYPE_OTHER) ?? 0);
            $totalCost = round($purchase + $feed + $health + $overhead, 2);

            $eggs = (int) ($eggRows->get($batch->id)?->eggs ?? 0);
            $eggIncome = round((float) ($eggRows->get($batch->id)?->income ?? 0), 2);
            $saleIncome = round((float) ($saleRows->get($batch->id)?->income ?? 0), 2);
            $totalRevenue = round($eggIncome + $saleIncome, 2);

            return [
                'id' => $batch->id,
                'batch_no' => $batch->batch_no,
                'name' => $batch->name,
                'type' => $batch->animalType?->name ?? '-',
                'status' => $batch->status,
                'initial_qty' => $batch->initial_qty,
                'current_qty' => $batch->current_qty,
                'mortality_rate' => $batch->mortalityRate(),
                'fcr' => $batch->fcr(),
                'total_cost' => $totalCost,
                'eggs' => $eggs,
                'egg_income' => $eggIncome,
                'sale_income' => $saleIncome,
                'total_revenue' => $totalRevenue,
                'net_profit' => round($totalRevenue - $totalCost, 2),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function financialSummary(string $from, string $to): array
    {
        $salesByCategory = Sale::query()
            ->whereBetween('sale_date', [$from, $to])
            ->selectRaw('sale_category, SUM(total_amount) as billed, SUM(paid_amount) as collected')
            ->groupBy('sale_category')
            ->get()
            ->keyBy('sale_category');

        $costByType = CostEntry::query()
            ->whereBetween('date', [$from, $to])
            ->selectRaw('cost_type, SUM(amount) as total')
            ->groupBy('cost_type')
            ->pluck('total', 'cost_type');

        $cashIn = (float) Transaction::where('type', Transaction::TYPE_IN)->whereBetween('date', [$from, $to])->sum('amount');
        $cashOut = (float) Transaction::where('type', Transaction::TYPE_OUT)->whereBetween('date', [$from, $to])->sum('amount');

        $totalBilledSales = round((float) $salesByCategory->sum('billed'), 2);
        $totalCosts = round((float) $costByType->sum(), 2);

        $accounts = Account::where('is_active', true)->get()->map(fn (Account $a) => [
            'name' => $a->name,
            'type' => $a->type,
            'balance' => $a->currentBalance(),
        ]);

        $totalReceivable = round((float) Customer::all()->sum(fn (Customer $c) => max(0, $c->currentReceivable())), 2);
        $totalPayable = round((float) Supplier::all()->sum(fn (Supplier $s) => max(0, $s->currentPayable())), 2);

        $typeBreakdown = AnimalType::all()->map(function (AnimalType $type) use ($from, $to): array {
            if ($type->isBatch()) {
                $ids = Batch::where('animal_type_id', $type->id)->pluck('id');
                $cost = $ids->isEmpty() ? 0.0 : (float) CostEntry::where('costable_type', Batch::class)->whereIn('costable_id', $ids)->whereBetween('date', [$from, $to])->sum('amount');
                $sales = $ids->isEmpty() ? 0.0 : (float) SaleItem::where('sellable_type', Batch::class)->whereIn('sellable_id', $ids)->whereHas('sale', fn ($q) => $q->whereBetween('sale_date', [$from, $to]))->sum('total_price');
                $prod = $ids->isEmpty() ? 0.0 : (float) EggRecord::whereIn('batch_id', $ids)->whereBetween('date', [$from, $to])->sum(DB::raw('good_qty * estimated_rate'));
            } else {
                $ids = Animal::where('animal_type_id', $type->id)->pluck('id');
                $cost = $ids->isEmpty() ? 0.0 : (float) CostEntry::where('costable_type', Animal::class)->whereIn('costable_id', $ids)->whereBetween('date', [$from, $to])->sum('amount');
                $sales = $ids->isEmpty() ? 0.0 : (float) SaleItem::where('sellable_type', Animal::class)->whereIn('sellable_id', $ids)->whereHas('sale', fn ($q) => $q->whereBetween('sale_date', [$from, $to]))->sum('total_price');
                $prod = $ids->isEmpty() ? 0.0 : (float) MilkRecord::whereIn('animal_id', $ids)->whereBetween('date', [$from, $to])->sum(DB::raw('total_qty * estimated_rate'));
            }

            return [
                'name' => $type->name.($type->name_bn ? " ({$type->name_bn})" : ''),
                'cost' => round($cost, 2),
                'production_value' => round($prod, 2),
                'direct_sales' => round($sales, 2),
                'net' => round($prod + $sales - $cost, 2),
            ];
        });

        return [
            'from' => $from,
            'to' => $to,
            'salesByCategory' => $salesByCategory,
            'costByType' => $costByType,
            'totalBilledSales' => $totalBilledSales,
            'totalCosts' => $totalCosts,
            'netAccrualProfit' => round($totalBilledSales - $totalCosts, 2),
            'cashIn' => round($cashIn, 2),
            'cashOut' => round($cashOut, 2),
            'netCashflow' => round($cashIn - $cashOut, 2),
            'accounts' => $accounts,
            'totalReceivable' => $totalReceivable,
            'totalPayable' => $totalPayable,
            'typeBreakdown' => $typeBreakdown,
        ];
    }
}
