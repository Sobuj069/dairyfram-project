<?php

namespace App\Filament\Widgets;

use App\Models\Transaction;
use App\Support\RoleAccess;
use Filament\Widgets\ChartWidget;

class IncomeExpenseChart extends ChartWidget
{
    protected static ?int $sort = 2;

    public function getHeading(): string
    {
        return __('Monthly Cash IN vs OUT (Last 6 Months)');
    }

    public static function canView(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    protected function getData(): array
    {
        $labels = [];
        $inData = [];
        $outData = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $start = $month->copy()->startOfMonth()->toDateString();
            $end = $month->copy()->endOfMonth()->toDateString();

            $labels[] = $month->format('M Y');
            $inData[] = (float) Transaction::where('type', Transaction::TYPE_IN)->whereBetween('date', [$start, $end])->sum('amount');
            $outData[] = (float) Transaction::where('type', Transaction::TYPE_OUT)->whereBetween('date', [$start, $end])->sum('amount');
        }

        return [
            'datasets' => [
                [
                    'label' => __('Cash IN (৳)'),
                    'data' => $inData,
                    'backgroundColor' => '#10b981',
                ],
                [
                    'label' => __('Cash OUT (৳)'),
                    'data' => $outData,
                    'backgroundColor' => '#ef4444',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
