<?php

namespace App\Filament\Pages;

use App\Models\Animal;
use App\Models\AnimalType;
use App\Services\ReportService;
use App\Services\SpreadsheetExportService;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class AnimalProfitLossReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.animal-profit-loss-report';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('Animal P&L Report');
    }

    public function getTitle(): string
    {
        return __('Animal Profit & Loss');
    }

    public ?int $animalTypeId = null;

    public ?string $status = null;

    public static function canAccess(): bool
    {
        return RoleAccess::allows(RoleAccess::REPORTS);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getRows(): Collection
    {
        return app(ReportService::class)->animalProfitLoss($this->animalTypeId, $this->status);
    }

    public function getAnimalTypes(): Collection
    {
        return AnimalType::where('tracking_mode', AnimalType::TRACKING_INDIVIDUAL)->pluck('name', 'id');
    }

    public function getStatuses(): array
    {
        return Animal::statuses();
    }

    public function exportCsv(): StreamedResponse
    {
        $rows = $this->getRows();

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tag No', 'Name', 'Type', 'Status', 'Purchase', 'Feed', 'Health', 'Breeding', 'Overhead', 'Total Cost', 'Milk (L)', 'Milk Income', 'Sale Income', 'Net Profit']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['tag_no'], $r['name'], $r['type'], $r['status'],
                    $r['purchase'], $r['feed'], $r['health'], $r['breeding'], $r['overhead'],
                    $r['total_cost'], $r['milk_litres'], $r['milk_income'], $r['sale_income'], $r['net_profit'],
                ]);
            }
            fclose($out);
        }, 'animal-profit-loss.csv');
    }

    public function exportXlsx(): BinaryFileResponse
    {
        $rows = $this->getRows()->map(fn (array $r): array => [
            $r['tag_no'], $r['name'], $r['type'], $r['status'],
            $r['purchase'], $r['feed'], $r['health'], $r['breeding'], $r['overhead'],
            $r['total_cost'], $r['milk_litres'], $r['milk_income'], $r['sale_income'], $r['net_profit'],
        ])->all();

        return app(SpreadsheetExportService::class)->downloadXlsx('animal-profit-loss.xlsx', [[
            'name' => 'Animal P&L',
            'headings' => ['Tag No', 'Name', 'Type', 'Status', 'Purchase', 'Feed', 'Health', 'Breeding', 'Overhead', 'Total Cost', 'Milk (L)', 'Milk Income', 'Sale Income', 'Net Profit'],
            'rows' => $rows,
        ]]);
    }
}
