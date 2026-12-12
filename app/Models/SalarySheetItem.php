<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalarySheetItem extends Model
{
    protected $fillable = [
        'salary_sheet_id', 'employee_id', 'present_days', 'half_days',
        'absent_days', 'leave_days', 'base_salary', 'bonus',
        'deduction', 'advance_deduction', 'net_payable',
    ];

    protected function casts(): array
    {
        return [
            'present_days' => 'integer',
            'half_days' => 'integer',
            'absent_days' => 'integer',
            'leave_days' => 'integer',
            'base_salary' => 'decimal:2',
            'bonus' => 'decimal:2',
            'deduction' => 'decimal:2',
            'advance_deduction' => 'decimal:2',
            'net_payable' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $item): void {
            $item->net_payable = max(
                0.0,
                round(
                    (float) $item->base_salary
                    + (float) $item->bonus
                    - (float) $item->deduction
                    - (float) $item->advance_deduction,
                    2
                )
            );
        });
    }

    public function sheet(): BelongsTo
    {
        return $this->belongsTo(SalarySheet::class, 'salary_sheet_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
