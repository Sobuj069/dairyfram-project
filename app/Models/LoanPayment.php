<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class LoanPayment extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    protected $fillable = [
        'loan_id', 'account_id', 'payment_date', 'principal_paid',
        'interest_paid', 'total_paid', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'principal_paid' => 'decimal:2',
            'interest_paid' => 'decimal:2',
            'total_paid' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $payment): void {
            if ($payment->user_id === null) {
                $payment->user_id = auth()->id();
            }
        });

        static::saving(function (self $payment): void {
            $payment->total_paid = round((float) $payment->principal_paid + (float) $payment->interest_paid, 2);
        });

        static::saved(function (self $payment): void {
            $payment->syncEffects();
            $payment->loan?->recalculatePaid();
        });

        static::deleted(function (self $payment): void {
            app(LedgerService::class)->removeTransactionsFor($payment);
            $payment->loan?->recalculatePaid();
        });
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function syncEffects(): void
    {
        DB::transaction(function (): void {
            $lender = $this->loan?->lender_name ?? 'Lender';
            app(LedgerService::class)->syncTransaction(
                $this,
                $this->account_id,
                Transaction::TYPE_OUT,
                (float) $this->total_paid,
                $this->payment_date->toDateString(),
                'loan_repayment',
                "Loan Repayment - {$lender}"
            );
        });
    }
}
