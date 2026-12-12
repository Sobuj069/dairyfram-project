<?php

namespace App\Filament\Pages;

use App\Models\AnimalType;
use App\Models\Batch;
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

class BatchProfitLossReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.batch-profit-loss-report';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('Poultry Batch P&L');
    }

    public function getTitle(): string
    {
        return __('Poultry & Duck Batch P&L');
    }

    public ?int $animalTypeId = null;

    public ?string $status = null;

    public static function canAccess(): bool
    {
        return RoleAccess::allows(RoleAccess::REPORTS);
    }

    public function getRows(): Collection
    {
        return app(ReportService::class)->batchProfitLoss($this->animalTypeId, $this->status);
    }

    public function getBatchTypes(): Collection
    {
        return AnimalType::where('tracking_mode', AnimalType::TRACKING_BATCH)->pluck('name', 'id');
    }

    public function getStatuses(): array
    {
        return Batch::statuses();
    }

    public function exportCsv(): StreamedResponse
    {
        $rows = $this->getRows();

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Batch No', 'Name', 'Type', 'Status', 'Initial', 'Alive', 'Mortality %', 'FCR', 'Total Cost', 'Good Eggs', 'Egg Income', 'Sales Income', 'Net Profit']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['batch_no'], $r['name'], $r['type'], $r['status'],
                    $r['initial_qty'], $r['current_qty'], $r['mortality_rate'], $r['fcr'] ?? '-',
                    $r['total_cost'], $r['eggs'], $r['egg_income'], $r['sale_income'], $r['net_profit'],
                ]);
            }
            fclose($out);
        }, 'batch-profit-loss.csv');
    }

    public function exportXlsx(): BinaryFileResponse
    {
        $rows = $this->getRows()->map(fn (array $r): array => [
            $r['batch_no'], $r['name'], $r['type'], $r['status'],
            $r['initial_qty'], $r['current_qty'], $r['mortality_rate'], $r['fcr'] ?? '-',
            $r['total_cost'], $r['eggs'], $r['egg_income'], $r['sale_income'], $r['net_profit'],
        ])->all();

        return app(SpreadsheetExportService::class)->downloadXlsx('batch-profit-loss.xlsx', [[
            'name' => 'Batch P&L',
            'headings' => ['Batch No', 'Name', 'Type', 'Status', 'Initial', 'Alive', 'Mortality %', 'FCR', 'Total Cost', 'Good Eggs', 'Egg Income', 'Sales Income', 'Net Profit'],
            'rows' => $rows,
        ]]);
    }
}
