<?php

namespace App\Filament\Widgets;

use App\Models\Animal;
use App\Models\Batch;
use App\Models\EggRecord;
use App\Models\MilkRecord;
use App\Models\Transaction;
use App\Support\RoleAccess;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FarmStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        $livingAnimals = Animal::living()->count();
        $runningBirds = (int) Batch::where('status', Batch::STATUS_RUNNING)->sum('current_qty');
        $todayMilk = (float) MilkRecord::where('date', $today)->sum('total_qty');
        $todayEggs = (int) EggRecord::where('date', $today)->sum('good_qty');

        $stats = [
            Stat::make(__('Livestock (Cows / Goats)'), (string) $livingAnimals)
                ->description(__('Active tagged animals'))
                ->color('success'),
            Stat::make(__('Poultry & Ducks'), number_format($runningBirds))
                ->description(__('Running batch birds'))
                ->color('warning'),
            Stat::make(__("Today's Milk"), number_format($todayMilk, 1).' L')
                ->description(__("Today's Eggs").": {$todayEggs} ".__('pcs'))
                ->color('info'),
        ];

        if (RoleAccess::allows(RoleAccess::FINANCE)) {
            $monthIn = (float) Transaction::where('type', Transaction::TYPE_IN)->where('date', '>=', $monthStart)->sum('amount');
            $monthOut = (float) Transaction::where('type', Transaction::TYPE_OUT)->where('date', '>=', $monthStart)->sum('amount');
            $net = $monthIn - $monthOut;

            $stats[] = Stat::make(__('This Month Net Cashflow'), '৳ '.number_format($net, 0))
                ->description(__('IN').': ৳'.number_format($monthIn, 0).' | '.__('OUT').': ৳'.number_format($monthOut, 0))
                ->color($net >= 0 ? 'success' : 'danger');
        }

        return $stats;
    }
}
