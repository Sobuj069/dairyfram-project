<?php

namespace App\Filament\Widgets;

use App\Models\BreedingRecord;
use App\Models\Item;
use App\Models\Treatment;
use App\Models\Vaccination;
use Filament\Widgets\Widget;

class FarmAlertsWidget extends Widget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.farm-alerts';

    protected function getViewData(): array
    {
        $today = now()->toDateString();
        $nextTwoWeeks = now()->addDays(14)->toDateString();

        return [
            'lowStockItems' => Item::query()->lowStock()->with('unit')->limit(10)->get(),
            'dueVaccinations' => Vaccination::query()
                ->whereNotNull('next_due_date')
                ->where('next_due_date', '<=', $nextTwoWeeks)
                ->with(['vaccine', 'target'])
                ->orderBy('next_due_date')
                ->limit(10)
                ->get(),
            'upcomingCalvings' => BreedingRecord::query()
                ->where('status', 'pregnant')
                ->whereNotNull('expected_calving_date')
                ->where('expected_calving_date', '<=', $nextTwoWeeks)
                ->with('animal')
                ->orderBy('expected_calving_date')
                ->limit(10)
                ->get(),
            'activeWithdrawals' => Treatment::query()
                ->whereNotNull('withdrawal_until')
                ->where('withdrawal_until', '>=', $today)
                ->with('target')
                ->orderBy('withdrawal_until')
                ->limit(10)
                ->get(),
        ];
    }
}
