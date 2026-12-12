<?php

namespace App\Filament\Pages;

use App\Models\CostEntry;
use App\Services\ReportService;
use App\Services\SpreadsheetExportService;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

class DetailedFarmReports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.detailed-farm-reports';

    public string $from = '';

    public string $to = '';

    public string $tab = 'milk';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('Production & Cost Analytics');
    }

    public function getTitle(): string
    {
        return __('Detailed Production, Growth & Cost Reports');
    }

    public static function canAccess(): bool
    {
        return RoleAccess::allows(RoleAccess::REPORTS);
    }

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['milk', 'eggs', 'growth', 'costs_mortality'], true)) {
            $this->tab = $tab;
        }
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getMilkRows(): Collection
    {
        return app(ReportService::class)->milkYieldRanking($this->from, $this->to);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getEggRows(): Collection
    {
        return app(ReportService::class)->eggLayingReport($this->from, $this->to);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getGrowthRows(): Collection
    {
        return app(ReportService::class)->weightGrowthReport();
    }

    /**
     * @return array<string, mixed>
     */
    public function getCostAndMortality(): array
    {
        return app(ReportService::class)->costAndMortalityReport($this->from, $this->to);
    }

    public function exportXlsx(): BinaryFileResponse
    {
        $milk = $this->getMilkRows()->map(fn (array $r, int $i): array => [
            $i + 1, $r['tag_no'], $r['name'], $r['type'], $r['days'],
            $r['morning_qty'], $r['evening_qty'], $r['total_qty'], $r['avg_daily'], $r['avg_fat'] ?? '-', $r['revenue'],
        ])->all();

        $eggs = $this->getEggRows()->map(fn (array $r): array => [
            $r['batch_no'], $r['name'], $r['type'], $r['birds'], $r['days'],
            $r['good_qty'], $r['broken_qty'], $r['total_qty'], $r['laying_percent'], $r['revenue'],
        ])->all();

        $growth = $this->getGrowthRows()->map(fn (array $r): array => [
            $r['tag_no'], $r['name'], $r['type'], $r['status'],
            $r['start_weight'], $r['latest_weight'], $r['total_gain'], $r['days'], $r['adg_kg'],
        ])->all();

        $cm = $this->getCostAndMortality();
        $costTypes = CostEntry::costTypes();
        $costs = collect($cm['costsByType'])->map(fn ($row): array => [
            $costTypes[$row->cost_type] ?? $row->cost_type,
            (int) $row->entries,
            round((float) $row->total, 2),
        ])->all();

        $deaths = collect($cm['deaths'])->map(fn (array $d): array => [
            $d['date'], $d['target_type'], $d['target'], $d['qty'], $d['cause'],
        ])->all();

        return app(SpreadsheetExportService::class)->downloadXlsx(
            "detailed-farm-reports-{$this->from}-to-{$this->to}.xlsx",
            [
                ['name' => 'Milk Ranking', 'headings' => ['Rank', 'Tag No', 'Name', 'Type', 'Days', 'Morning (L)', 'Evening (L)', 'Total (L)', 'Avg/Day (L)', 'Avg Fat %', 'Revenue'], 'rows' => $milk],
                ['name' => 'Egg Laying %', 'headings' => ['Batch No', 'Name', 'Type', 'Birds', 'Days', 'Good Eggs', 'Broken Eggs', 'Total Eggs', 'Laying %', 'Revenue'], 'rows' => $eggs],
                ['name' => 'Weight ADG', 'headings' => ['Tag No', 'Name', 'Type', 'Status', 'Start (kg)', 'Latest (kg)', 'Gain (kg)', 'Days', 'ADG (kg/day)'], 'rows' => $growth],
                ['name' => 'Costs Breakdown', 'headings' => ['Cost Type', 'Entries', 'Total Cost'], 'rows' => $costs],
                ['name' => 'Mortality', 'headings' => ['Date', 'Type', 'Target', 'Qty', 'Cause'], 'rows' => $deaths],
            ]
        );
    }
}
