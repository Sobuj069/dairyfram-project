<?php

namespace App\Filament\Pages;

use App\Models\CostEntry;
use App\Models\FarmSetting;
use App\Models\Sale;
use App\Services\ReportService;
use App\Support\RoleAccess;
use BackedEnum;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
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
}
