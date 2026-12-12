<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalarySheet extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PAID = 'paid';

    protected $fillable = [
        'month', 'year', 'generated_date', 'account_id', 'status',
        'total_base', 'total_bonus', 'total_deduction', 'total_net',
        'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'generated_date' => 'date',
            'total_base' => 'decimal:2',
            'total_bonus' => 'decimal:2',
            'total_deduction' => 'decimal:2',
            'total_net' => 'decimal:2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT => __('Draft'),
            self::STATUS_PAID => __('Paid'),
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $sheet): void {
            if ($sheet->user_id === null) {
                $sheet->user_id = auth()->id();
            }
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalarySheetItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalaryPayment::class);
    }

    public function recalculateTotals(): void
    {
        $this->load('items');

        $this->updateQuietly([
            'total_base' => round((float) $this->items->sum('base_salary'), 2),
            'total_bonus' => round((float) $this->items->sum('bonus'), 2),
            'total_deduction' => round((float) $this->items->sum(fn (SalarySheetItem $item): float => (float) $item->deduction + (float) $item->advance_deduction), 2),
            'total_net' => round((float) $this->items->sum('net_payable'), 2),
        ]);
    }
}
