<?php

namespace App\Filament\Widgets;

use App\Models\MilkRecord;
use Filament\Widgets\ChartWidget;

class MilkProductionChart extends ChartWidget
{
    protected static ?int $sort = 3;

    public function getHeading(): string
    {
        return __('Daily Milk Production (Last 14 Days)');
    }

    protected function getData(): array
    {
        $labels = [];
        $data = [];

        for ($i = 13; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $labels[] = now()->subDays($i)->format('d M');
            $data[] = (float) MilkRecord::where('date', $date)->sum('total_qty');
        }

        return [
            'datasets' => [
                [
                    'label' => __('Milk (Litres)'),
                    'data' => $data,
                    'borderColor' => '#0ea5e9',
                    'fill' => false,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
