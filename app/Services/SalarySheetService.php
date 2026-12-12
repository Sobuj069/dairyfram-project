<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\SalaryPayment;
use App\Models\SalarySheet;
use App\Models\SalarySheetItem;
use App\Support\FarmContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SalarySheetService
{
    /**
     * Generate or refresh a draft monthly salary sheet from employee salaries, attendance, and open advances.
     */
    public function generateDraft(int $month, int $year, ?string $notes = null): SalarySheet
    {
        return DB::transaction(function () use ($month, $year, $notes): SalarySheet {
            $farmId = FarmContext::currentIdForCreate();

            $sheet = SalarySheet::firstOrCreate(
                ['farm_id' => $farmId, 'month' => $month, 'year' => $year],
                [
                    'generated_date' => now()->toDateString(),
                    'status' => SalarySheet::STATUS_DRAFT,
                    'notes' => $notes,
                ]
            );

            if ($sheet->status === SalarySheet::STATUS_PAID) {
                return $sheet->load('items.employee');
            }

            if ($notes !== null) {
                $sheet->updateQuietly(['notes' => $notes]);
            }

            $startDate = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
            $endDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

            $employees = Employee::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            $alreadyPaidIds = SalaryPayment::query()
                ->where('month', $month)
                ->where('year', $year)
                ->pluck('employee_id')
                ->flip();

            $attendanceRows = Attendance::query()
                ->whereDate('date', '>=', $startDate)
                ->whereDate('date', '<=', $endDate)
                ->get()
                ->groupBy('employee_id');

            foreach ($employees as $employee) {
                if ($alreadyPaidIds->has($employee->id)) {
                    continue;
                }

                $records = $attendanceRows->get($employee->id, collect());
                $presentDays = $records->where('status', 'present')->count();
                $halfDays = $records->where('status', 'half_day')->count();
                $absentDays = $records->where('status', 'absent')->count();
                $leaveDays = $records->where('status', 'leave')->count();

                $baseSalary = round((float) $employee->monthly_salary, 2);
                $attendanceDeduction = round(($baseSalary / 30) * ($absentDays + ($halfDays * 0.5)), 2);

                $existing = SalarySheetItem::query()
                    ->where('salary_sheet_id', $sheet->id)
                    ->where('employee_id', $employee->id)
                    ->first();

                $bonus = $existing ? round((float) $existing->bonus, 2) : 0.0;
                $maxPayableBeforeAdvance = max(0.0, round($baseSalary + $bonus - $attendanceDeduction, 2));
                $advanceDeduction = min($employee->openAdvanceBalance(), $maxPayableBeforeAdvance);

                SalarySheetItem::updateOrCreate(
                    [
                        'salary_sheet_id' => $sheet->id,
                        'employee_id' => $employee->id,
                    ],
                    [
                        'present_days' => $presentDays,
                        'half_days' => $halfDays,
                        'absent_days' => $absentDays,
                        'leave_days' => $leaveDays,
                        'base_salary' => $baseSalary,
                        'bonus' => $bonus,
                        'deduction' => $attendanceDeduction,
                        'advance_deduction' => $advanceDeduction,
                    ]
                );
            }

            $sheet->recalculateTotals();

            return $sheet->fresh(['items.employee']);
        });
    }

    /**
     * Pay all items in a draft salary sheet, recovering open employee advances and posting ledger entries.
     */
    public function paySheet(SalarySheet $sheet, int $accountId, string $paymentDate): int
    {
        return DB::transaction(function () use ($sheet, $accountId, $paymentDate): int {
            if ($sheet->status === SalarySheet::STATUS_PAID) {
                return 0;
            }

            $sheet->load('items.employee');
            $paidCount = 0;

            foreach ($sheet->items as $item) {
                $exists = SalaryPayment::query()
                    ->where('employee_id', $item->employee_id)
                    ->where('month', $sheet->month)
                    ->where('year', $sheet->year)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $openAdvance = $item->employee?->openAdvanceBalance() ?? 0.0;
                $advanceDeduction = min(
                    round((float) $item->advance_deduction, 2),
                    $openAdvance,
                    max(0.0, round((float) $item->base_salary + (float) $item->bonus - (float) $item->deduction, 2))
                );

                SalaryPayment::create([
                    'employee_id' => $item->employee_id,
                    'salary_sheet_id' => $sheet->id,
                    'month' => $sheet->month,
                    'year' => $sheet->year,
                    'base_salary' => $item->base_salary,
                    'bonus' => $item->bonus,
                    'deduction' => $item->deduction,
                    'advance_deduction' => $advanceDeduction,
                    'payment_date' => $paymentDate,
                    'account_id' => $accountId,
                    'notes' => "Salary Sheet #{$sheet->id}",
                ]);

                $paidCount++;
            }

            $sheet->update([
                'status' => SalarySheet::STATUS_PAID,
                'account_id' => $accountId,
            ]);
            $sheet->recalculateTotals();

            return $paidCount;
        });
    }
}
