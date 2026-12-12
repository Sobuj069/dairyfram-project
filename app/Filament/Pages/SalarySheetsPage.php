<?php

namespace App\Filament\Pages;

use App\Models\Account;
use App\Models\SalarySheet;
use App\Models\SalarySheetItem;
use App\Services\SalarySheetService;
use App\Services\SpreadsheetExportService;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

class SalarySheetsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.salary-sheets';

    public int $month = 1;

    public int $year = 2026;

    public ?int $accountId = null;

    public string $paymentDate = '';

    /**
     * @var array<int, array{id: int, employee_id: int, employee_name: string, designation: string, present_days: int, half_days: int, absent_days: int, leave_days: int, base_salary: float, bonus: float|string, deduction: float|string, advance_deduction: float|string, net_payable: float}>
     */
    public array $items = [];

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('HR & Payroll');
    }

    public static function getNavigationLabel(): string
    {
        return __('Salary Sheets');
    }

    public function getTitle(): string
    {
        return __('Monthly Salary Sheets');
    }

    public static function canAccess(): bool
    {
        return RoleAccess::allows(RoleAccess::HR);
    }

    public function mount(): void
    {
        $this->month = (int) now()->format('n');
        $this->year = (int) now()->format('Y');
        $this->paymentDate = now()->toDateString();
        $this->accountId = Account::where('is_active', true)->value('id');
        $this->loadCurrentSheet();
    }

    public function updatedMonth(): void
    {
        $this->loadCurrentSheet();
    }

    public function updatedYear(): void
    {
        $this->loadCurrentSheet();
    }

    public function getCurrentSheet(): ?SalarySheet
    {
        return SalarySheet::query()
            ->with(['items.employee', 'account'])
            ->where('month', $this->month)
            ->where('year', $this->year)
            ->first();
    }

    public function loadCurrentSheet(): void
    {
        $sheet = $this->getCurrentSheet();
        if (! $sheet) {
            $this->items = [];

            return;
        }

        $this->items = $sheet->items->map(fn (SalarySheetItem $item): array => [
            'id' => $item->id,
            'employee_id' => $item->employee_id,
            'employee_name' => $item->employee?->name ?? '-',
            'designation' => $item->employee?->designation ?? '-',
            'present_days' => (int) $item->present_days,
            'half_days' => (int) $item->half_days,
            'absent_days' => (int) $item->absent_days,
            'leave_days' => (int) $item->leave_days,
            'base_salary' => (float) $item->base_salary,
            'bonus' => (float) $item->bonus,
            'deduction' => (float) $item->deduction,
            'advance_deduction' => (float) $item->advance_deduction,
            'net_payable' => (float) $item->net_payable,
        ])->values()->all();
    }

    public function generateDraft(): void
    {
        app(SalarySheetService::class)->generateDraft($this->month, $this->year);
        $this->loadCurrentSheet();

        Notification::make()
            ->title(__('Salary sheet generated for :month/:year', ['month' => $this->month, 'year' => $this->year]))
            ->success()
            ->send();
    }

    public function saveAdjustments(): void
    {
        $sheet = $this->getCurrentSheet();
        if (! $sheet || $sheet->status === SalarySheet::STATUS_PAID) {
            return;
        }

        foreach ($this->items as $row) {
            $item = SalarySheetItem::find($row['id']);
            if (! $item || $item->salary_sheet_id !== $sheet->id) {
                continue;
            }

            $item->update([
                'bonus' => max(0.0, (float) ($row['bonus'] ?? 0)),
                'deduction' => max(0.0, (float) ($row['deduction'] ?? 0)),
                'advance_deduction' => max(0.0, (float) ($row['advance_deduction'] ?? 0)),
            ]);
        }

        $sheet->recalculateTotals();
        $this->loadCurrentSheet();

        Notification::make()->title(__('Salary sheet adjustments saved'))->success()->send();
    }

    public function paySheet(): void
    {
        $sheet = $this->getCurrentSheet();
        if (! $sheet) {
            Notification::make()->title(__('Generate the salary sheet first'))->warning()->send();

            return;
        }

        if ($sheet->status === SalarySheet::STATUS_PAID) {
            Notification::make()->title(__('This salary sheet is already paid'))->warning()->send();

            return;
        }

        if (! $this->accountId) {
            Notification::make()->title(__('Select a payment account'))->danger()->send();

            return;
        }

        $this->saveAdjustments();
        $paid = app(SalarySheetService::class)->paySheet($sheet->fresh(), $this->accountId, $this->paymentDate ?: now()->toDateString());
        $this->loadCurrentSheet();

        Notification::make()
            ->title(__('Paid salary sheet for :count employee(s)', ['count' => $paid]))
            ->success()
            ->send();
    }

    public function exportXlsx(): ?BinaryFileResponse
    {
        $sheet = $this->getCurrentSheet();
        if (! $sheet) {
            Notification::make()->title(__('No salary sheet to export'))->warning()->send();

            return null;
        }

        $rows = $sheet->items->map(fn (SalarySheetItem $item): array => [
            $item->employee?->name ?? '-',
            $item->employee?->designation ?? '-',
            $item->present_days,
            $item->half_days,
            $item->absent_days,
            $item->leave_days,
            (float) $item->base_salary,
            (float) $item->bonus,
            (float) $item->deduction,
            (float) $item->advance_deduction,
            (float) $item->net_payable,
        ])->all();

        return app(SpreadsheetExportService::class)->downloadXlsx(
            "salary-sheet-{$this->year}-{$this->month}.xlsx",
            [[
                'name' => "Salary {$this->month}-{$this->year}",
                'headings' => ['Employee', 'Designation', 'Present', 'Half Day', 'Absent', 'Leave', 'Base Salary', 'Bonus', 'Deduction', 'Advance Ded.', 'Net Payable'],
                'rows' => $rows,
            ]]
        );
    }

    /**
     * @return Collection<int, string>
     */
    public function getAccounts(): Collection
    {
        return Account::where('is_active', true)->pluck('name', 'id');
    }

    /**
     * @return Collection<int, SalarySheet>
     */
    public function getHistory(): Collection
    {
        return SalarySheet::query()->with('account')->orderByDesc('year')->orderByDesc('month')->limit(12)->get();
    }
}
