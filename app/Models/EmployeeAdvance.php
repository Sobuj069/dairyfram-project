<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class EmployeeAdvance extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    public const STATUS_OPEN = 'open';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_SETTLED = 'settled';

    protected $fillable = [
        'employee_id', 'date', 'amount', 'recovered_amount',
        'account_id', 'status', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
            'recovered_amount' => 'decimal:2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_OPEN => __('Open'),
            self::STATUS_PARTIAL => __('Partial'),
            self::STATUS_SETTLED => __('Settled'),
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $advance): void {
            if ($advance->user_id === null) {
                $advance->user_id = auth()->id();
            }
        });

        static::saving(function (self $advance): void {
            $amount = round((float) $advance->amount, 2);
            $recovered = min($amount, max(0.0, round((float) $advance->recovered_amount, 2)));
            $advance->recovered_amount = $recovered;
            $advance->status = $recovered >= $amount && $amount > 0
                ? self::STATUS_SETTLED
                : ($recovered > 0 ? self::STATUS_PARTIAL : self::STATUS_OPEN);
        });

        static::saved(function (self $advance): void {
            $advance->syncEffects();
        });

        static::deleted(function (self $advance): void {
            app(LedgerService::class)->removeTransactionsFor($advance);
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

    public function deductions(): HasMany
    {
        return $this->hasMany(EmployeeAdvanceDeduction::class);
    }

    public function remainingAmount(): float
    {
        return max(0.0, round((float) $this->amount - (float) $this->recovered_amount, 2));
    }

    public function recalculateRecovered(): void
    {
        $totalRecovered = (float) $this->deductions()->sum('amount');
        $amount = round((float) $this->amount, 2);
        $recovered = min($amount, max(0.0, round($totalRecovered, 2)));
        $status = $recovered >= $amount && $amount > 0
            ? self::STATUS_SETTLED
            : ($recovered > 0 ? self::STATUS_PARTIAL : self::STATUS_OPEN);

        $this->updateQuietly([
            'recovered_amount' => $recovered,
            'status' => $status,
        ]);
    }

    public function syncEffects(): void
    {
        DB::transaction(function (): void {
            $name = $this->employee?->name ?? 'Staff';
            app(LedgerService::class)->syncTransaction(
                $this,
                $this->account_id,
                Transaction::TYPE_OUT,
                (float) $this->amount,
                $this->date->toDateString(),
                'salary_advance',
                "Salary Advance - {$name}"
            );
        });
    }
}
