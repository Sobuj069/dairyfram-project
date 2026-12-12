<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use App\Services\CostAllocationService;
use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class SalaryPayment extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    protected $fillable = [
        'employee_id', 'salary_sheet_id', 'month', 'year', 'base_salary', 'bonus',
        'deduction', 'advance_deduction', 'net_paid', 'payment_date', 'account_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'base_salary' => 'decimal:2',
            'bonus' => 'decimal:2',
            'deduction' => 'decimal:2',
            'advance_deduction' => 'decimal:2',
            'net_paid' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $sp): void {
            $sp->net_paid = max(
                0.0,
                round(
                    (float) $sp->base_salary
                    + (float) $sp->bonus
                    - (float) $sp->deduction
                    - (float) $sp->advance_deduction,
                    2
                )
            );
        });

        static::saved(function (self $sp): void {
            $sp->syncEffects();
        });

        static::deleting(function (self $sp): void {
            $sp->reverseAdvanceDeductions();
        });

        static::deleted(function (self $sp): void {
            app(CostAllocationService::class)->clearForSource($sp);
            app(LedgerService::class)->removeTransactionsFor($sp);
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function salarySheet(): BelongsTo
    {
        return $this->belongsTo(SalarySheet::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function advanceDeductions(): HasMany
    {
        return $this->hasMany(EmployeeAdvanceDeduction::class);
    }

    public function reverseAdvanceDeductions(): void
    {
        $advances = $this->advanceDeductions()->with('advance')->get();
        $this->advanceDeductions()->delete();

        foreach ($advances as $deduction) {
            $deduction->advance?->recalculateRecovered();
        }
    }

    public function syncAdvanceDeductions(): void
    {
        $this->reverseAdvanceDeductions();

        $remainingToRecover = round((float) $this->advance_deduction, 2);
        if ($remainingToRecover <= 0 || ! $this->employee_id) {
            return;
        }

        $openAdvances = EmployeeAdvance::query()
            ->where('employee_id', $this->employee_id)
            ->whereIn('status', [EmployeeAdvance::STATUS_OPEN, EmployeeAdvance::STATUS_PARTIAL])
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        foreach ($openAdvances as $advance) {
            if ($remainingToRecover <= 0) {
                break;
            }

            $available = $advance->remainingAmount();
            if ($available <= 0) {
                continue;
            }

            $applied = min($available, $remainingToRecover);
            EmployeeAdvanceDeduction::create([
                'employee_advance_id' => $advance->id,
                'salary_payment_id' => $this->id,
                'amount' => $applied,
            ]);

            $advance->recalculateRecovered();
            $remainingToRecover = round($remainingToRecover - $applied, 2);
        }
    }

    public function syncEffects(): void
    {
        DB::transaction(function (): void {
            $this->syncAdvanceDeductions();

            $date = $this->payment_date->toDateString();
            $amount = (float) $this->net_paid;
            $name = $this->employee?->name ?? 'Staff';
            $desc = "Salary {$this->month}/{$this->year} - {$name}";

            app(LedgerService::class)->syncTransaction(
                $this,
                $this->account_id,
                Transaction::TYPE_OUT,
                $amount,
                $date,
                'salary',
                $desc
            );

            $costs = app(CostAllocationService::class);
            $costs->clearForSource($this);

            if ($this->employee?->shed_id) {
                $costs->allocateToShed($this->employee->shed_id, CostEntry::TYPE_LABOR, $amount, $date, $this, $desc);
            } else {
                $costs->allocateFarmOverhead(CostEntry::TYPE_LABOR, $amount, $date, $this, $desc);
            }
        });
    }
}
