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
            Stat::make('Livestock (গরু/ছাগল)', (string) $livingAnimals)
                ->description('Active tagged animals')
                ->color('success'),
            Stat::make('Poultry & Ducks (মুরগি/হাঁস)', number_format($runningBirds))
                ->description('Running batch birds')
                ->color('warning'),
            Stat::make("Today's Milk (আজকের দুধ)", number_format($todayMilk, 1).' L')
                ->description("Today's Eggs: {$todayEggs} pcs")
                ->color('info'),
        ];

        if (RoleAccess::allows(RoleAccess::FINANCE)) {
            $monthIn = (float) Transaction::where('type', Transaction::TYPE_IN)->where('date', '>=', $monthStart)->sum('amount');
            $monthOut = (float) Transaction::where('type', Transaction::TYPE_OUT)->where('date', '>=', $monthStart)->sum('amount');
            $net = $monthIn - $monthOut;

            $stats[] = Stat::make('This Month Net Cashflow', '৳ '.number_format($net, 0))
                ->description('In: ৳'.number_format($monthIn, 0).' | Out: ৳'.number_format($monthOut, 0))
                ->color($net >= 0 ? 'success' : 'danger');
        }

        return $stats;
    }
}
