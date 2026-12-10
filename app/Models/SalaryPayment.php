<?php

namespace App\Models;

use App\Services\CostAllocationService;
use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class SalaryPayment extends Model
{
    protected $fillable = [
        'employee_id', 'month', 'year', 'base_salary', 'bonus',
        'deduction', 'net_paid', 'payment_date', 'account_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'base_salary' => 'decimal:2',
            'bonus' => 'decimal:2',
            'deduction' => 'decimal:2',
            'net_paid' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $sp): void {
            $sp->net_paid = max(0.0, round((float) $sp->base_salary + (float) $sp->bonus - (float) $sp->deduction, 2));
        });

        static::saved(function (self $sp): void {
            $sp->syncEffects();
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

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function syncEffects(): void
    {
        DB::transaction(function (): void {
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
