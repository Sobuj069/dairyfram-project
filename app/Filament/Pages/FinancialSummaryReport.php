<?php

namespace App\Filament\Pages;

use App\Models\CostEntry;
use App\Models\FarmSetting;
use App\Models\Sale;
use App\Services\ReportService;
use App\Services\SpreadsheetExportService;
use App\Support\RoleAccess;
use BackedEnum;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class FinancialSummaryReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.financial-summary-report';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('Farm Financial P&L');
    }

    public function getTitle(): string
    {
        return __('Farm Financial Summary & P&L');
    }

    public string $from = '';

    public string $to = '';

    public static function canAccess(): bool
    {
        return RoleAccess::allows(RoleAccess::REPORTS);
    }

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
    }

    /**
     * @return array<string, mixed>
     */
    public function getSummary(): array
    {
        return app(ReportService::class)->financialSummary($this->from, $this->to);
    }

    public function exportPdf(): StreamedResponse
    {
        $summary = $this->getSummary();
        $farm = FarmSetting::current();

        $pdf = Pdf::loadView('pdf.financial-summary', [
            'summary' => $summary,
            'farm' => $farm,
            'saleCategories' => Sale::categories(),
            'costTypes' => CostEntry::costTypes(),
        ]);

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf->output();
        }, "farm-financial-summary-{$this->from}-to-{$this->to}.pdf");
    }

    public function exportXlsx(): BinaryFileResponse
    {
        $summary = $this->getSummary();

        $overviewRows = [
            ['Period From', $summary['from']],
            ['Period To', $summary['to']],
            ['Total Billed Sales', $summary['totalBilledSales']],
            ['Total Farm Costs', $summary['totalCosts']],
            ['Net Accrual Profit', $summary['netAccrualProfit']],
            ['Cash IN', $summary['cashIn']],
            ['Cash OUT', $summary['cashOut']],
            ['Net Cashflow', $summary['netCashflow']],
            ['Total Receivable', $summary['totalReceivable']],
            ['Total Payable', $summary['totalPayable']],
        ];

        $typeRows = collect($summary['typeBreakdown'])->map(fn (array $t): array => [
            $t['name'],
            $t['cost'],
            $t['production_value'],
            $t['direct_sales'],
            $t['net'],
        ])->all();

        $accountRows = collect($summary['accounts'])->map(fn (array $a): array => [
            $a['name'],
            $a['type'],
            $a['balance'],
        ])->all();

        return app(SpreadsheetExportService::class)->downloadXlsx(
            "farm-financial-summary-{$this->from}-to-{$this->to}.xlsx",
            [
                ['name' => 'Summary', 'headings' => ['Metric', 'Amount'], 'rows' => $overviewRows],
                ['name' => 'By Animal Type', 'headings' => ['Animal Type', 'Cost', 'Production Value', 'Direct Sales', 'Net'], 'rows' => $typeRows],
                ['name' => 'Accounts', 'headings' => ['Account', 'Type', 'Balance'], 'rows' => $accountRows],
            ]
        );
    }
}
