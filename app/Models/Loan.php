<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Loan extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'lender_name', 'account_id', 'loan_date', 'principal_amount',
        'interest_rate', 'paid_amount', 'due_date', 'status', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'loan_date' => 'date',
            'due_date' => 'date',
            'principal_amount' => 'decimal:2',
            'interest_rate' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_ACTIVE => __('Active'),
            self::STATUS_CLOSED => __('Closed'),
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $loan): void {
            if ($loan->user_id === null) {
                $loan->user_id = auth()->id();
            }
        });

        static::saved(function (self $loan): void {
            $loan->syncEffects();
        });

        static::deleting(function (self $loan): void {
            $loan->payments->each->delete();
        });

        static::deleted(function (self $loan): void {
            app(LedgerService::class)->removeTransactionsFor($loan);
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(LoanPayment::class)->orderByDesc('payment_date');
    }

    public function remainingPrincipal(): float
    {
        return max(0.0, round((float) $this->principal_amount - (float) $this->paid_amount, 2));
    }

    public function recalculatePaid(): void
    {
        $paid = round((float) $this->payments()->sum('principal_paid'), 2);
        $principal = round((float) $this->principal_amount, 2);

        $this->updateQuietly([
            'paid_amount' => min($principal, $paid),
            'status' => $paid >= $principal && $principal > 0 ? self::STATUS_CLOSED : self::STATUS_ACTIVE,
        ]);
    }

    public function syncEffects(): void
    {
        DB::transaction(function (): void {
            app(LedgerService::class)->syncTransaction(
                $this,
                $this->account_id,
                Transaction::TYPE_IN,
                (float) $this->principal_amount,
                $this->loan_date->toDateString(),
                'loan_received',
                "Loan from {$this->lender_name}"
            );
        });
    }
}
