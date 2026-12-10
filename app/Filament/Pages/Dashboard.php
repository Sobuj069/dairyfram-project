<?php

namespace App\Filament\Pages;

use App\Models\Account;
use App\Models\Animal;
use App\Models\AnimalType;
use App\Models\Batch;
use App\Models\BreedingRecord;
use App\Models\EggRecord;
use App\Models\Item;
use App\Models\MilkRecord;
use App\Models\Sale;
use App\Models\Transaction;
use App\Models\Treatment;
use App\Models\Vaccination;
use App\Support\RoleAccess;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.pages.dashboard';

    public string $scope = 'all';

    public string $ledgerFilter = 'all';

    public function getHeading(): string
    {
        return '';
    }

    public function getTitle(): string
    {
        return __('Overview');
    }

    public static function getNavigationLabel(): string
    {
        return __('Overview');
    }

    public function setScope(string $scope): void
    {
        if (in_array($scope, ['all', 'individual', 'batch'], true)) {
            $this->scope = $scope;
        }
    }

    public function setLedgerFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'due', 'in'], true)) {
            $this->ledgerFilter = $filter;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboardData(): array
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $nextTwoWeeks = now()->addDays(14)->toDateString();

        $livingAnimals = Animal::living()->count();
        $runningBirds = (int) Batch::where('status', Batch::STATUS_RUNNING)->sum('current_qty');
        $todayMilk = (float) MilkRecord::where('date', $today)->sum('total_qty');
        $todayEggs = (int) EggRecord::where('date', $today)->sum('good_qty');

        $canSeeFinance = RoleAccess::allows(RoleAccess::FINANCE);
        $monthIn = $canSeeFinance ? (float) Transaction::where('type', Transaction::TYPE_IN)->where('date', '>=', $monthStart)->sum('amount') : 0.0;
        $monthOut = $canSeeFinance ? (float) Transaction::where('type', Transaction::TYPE_OUT)->where('date', '>=', $monthStart)->sum('amount') : 0.0;
        $netCashflow = $monthIn - $monthOut;

        $lowStockItems = Item::query()->lowStock()->with('unit')->limit(6)->get();
        $dueVaccinations = Vaccination::query()
            ->whereNotNull('next_due_date')
            ->where('next_due_date', '<=', $nextTwoWeeks)
            ->with(['vaccine', 'target'])
            ->orderBy('next_due_date')
            ->limit(6)
            ->get();
        $upcomingCalvings = BreedingRecord::query()
            ->where('status', 'pregnant')
            ->whereNotNull('expected_calving_date')
            ->where('expected_calving_date', '<=', $nextTwoWeeks)
            ->with('animal')
            ->orderBy('expected_calving_date')
            ->limit(6)
            ->get();
        $activeWithdrawals = Treatment::query()
            ->whereNotNull('withdrawal_until')
            ->where('withdrawal_until', '>=', $today)
            ->with('target')
            ->orderBy('withdrawal_until')
            ->limit(6)
            ->get();

        $unpaidSalesCount = $canSeeFinance ? Sale::where('payment_status', '!=', 'paid')->count() : 0;
        $unpaidSalesTotal = $canSeeFinance ? (float) Sale::where('payment_status', '!=', 'paid')->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as due')->value('due') : 0.0;

        $alertCount = $lowStockItems->count() + $dueVaccinations->count() + $activeWithdrawals->count() + $unpaidSalesCount;

        // 6-month Cash Movement bars
        $locale = app()->getLocale();
        $months = [];
        $maxBar = 1.0;
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i)->locale($locale);
            $s = $m->copy()->startOfMonth()->toDateString();
            $e = $m->copy()->endOfMonth()->toDateString();
            $in = $canSeeFinance ? (float) Transaction::where('type', Transaction::TYPE_IN)->whereBetween('date', [$s, $e])->sum('amount') : 0.0;
            $out = $canSeeFinance ? (float) Transaction::where('type', Transaction::TYPE_OUT)->whereBetween('date', [$s, $e])->sum('amount') : 0.0;
            $maxBar = max($maxBar, $in, $out);
            $months[] = [
                'label' => $m->translatedFormat('M Y'),
                'in' => $in,
                'out' => $out,
                'current' => $i === 0,
            ];
        }

        // Accounts list
        $accounts = $canSeeFinance
            ? Account::where('is_active', true)->get()->map(fn (Account $a): array => [
                'name' => $a->name,
                'type' => Account::types()[$a->type] ?? $a->type,
                'account_no' => $a->account_no ?: (Account::types()[$a->type] ?? ucfirst($a->type)),
                'balance' => $a->currentBalance(),
            ])
            : collect();
        $totalAccountBalance = round((float) $accounts->sum('balance'), 2);

        // Livestock breakdown by AnimalType
        $typeRows = AnimalType::where('is_active', true)->get()->map(function (AnimalType $type): array {
            $count = $type->isBatch()
                ? (int) Batch::where('animal_type_id', $type->id)->where('status', Batch::STATUS_RUNNING)->sum('current_qty')
                : Animal::living()->where('animal_type_id', $type->id)->count();

            return [
                'name' => app()->getLocale() === 'bn' && $type->name_bn ? $type->name_bn : $type->name,
                'mode' => $type->tracking_mode,
                'count' => $count,
            ];
        });

        // Recent ledger / unpaid sales rows
        $ledgerRows = collect();
        if ($canSeeFinance) {
            if ($this->ledgerFilter === 'due') {
                $ledgerRows = Sale::with('customer')
                    ->where('payment_status', '!=', 'paid')
                    ->orderByDesc('sale_date')
                    ->limit(6)
                    ->get()
                    ->map(fn (Sale $sale): array => [
                        'date' => $sale->sale_date->locale($locale)->translatedFormat('M d'),
                        'ref' => $sale->invoice_no,
                        'party' => $sale->customer?->name ?? __('Walk-in Customer'),
                        'category' => Sale::categories()[$sale->sale_category] ?? $sale->sale_category,
                        'amount' => $sale->due_amount,
                        'is_in' => true,
                        'flagged' => true,
                        'status' => __(ucfirst($sale->payment_status)),
                    ]);
            } else {
                $txQuery = Transaction::with('account')->orderByDesc('date')->orderByDesc('id');
                if ($this->ledgerFilter === 'in') {
                    $txQuery->where('type', Transaction::TYPE_IN);
                }
                $ledgerRows = $txQuery->limit(6)->get()->map(fn (Transaction $tx): array => [
                    'date' => $tx->date->locale($locale)->translatedFormat('M d'),
                    'ref' => $tx->account?->name ?? '-',
                    'party' => $tx->description,
                    'category' => __(ucfirst(str_replace('_', ' ', $tx->category))),
                    'amount' => (float) $tx->amount,
                    'is_in' => $tx->type === Transaction::TYPE_IN,
                    'flagged' => false,
                    'status' => $tx->type === Transaction::TYPE_IN ? __('IN') : __('OUT'),
                ]);
            }
        }

        // Milk last 14 days sparkline points
        $milkTrend = [];
        for ($d = 13; $d >= 0; $d--) {
            $milkTrend[] = (float) MilkRecord::where('date', now()->subDays($d)->toDateString())->sum('total_qty');
        }

        return [
            'livingAnimals' => $livingAnimals,
            'runningBirds' => $runningBirds,
            'todayMilk' => $todayMilk,
            'todayEggs' => $todayEggs,
            'canSeeFinance' => $canSeeFinance,
            'monthIn' => $monthIn,
            'monthOut' => $monthOut,
            'netCashflow' => $netCashflow,
            'unpaidSalesCount' => $unpaidSalesCount,
            'unpaidSalesTotal' => $unpaidSalesTotal,
            'alertCount' => $alertCount,
            'lowStockItems' => $lowStockItems,
            'dueVaccinations' => $dueVaccinations,
            'upcomingCalvings' => $upcomingCalvings,
            'activeWithdrawals' => $activeWithdrawals,
            'months' => $months,
            'maxBar' => $maxBar,
            'accounts' => $accounts,
            'totalAccountBalance' => $totalAccountBalance,
            'typeRows' => $typeRows,
            'ledgerRows' => $ledgerRows,
            'milkTrend' => $milkTrend,
        ];
    }
}
