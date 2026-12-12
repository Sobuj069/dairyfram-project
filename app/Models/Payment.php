<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;

class Payment extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    protected $fillable = [
        'payment_no', 'party_type', 'party_id', 'reference_type', 'reference_id',
        'account_id', 'date', 'direction', 'amount', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $payment): void {
            if (empty($payment->payment_no)) {
                $payment->payment_no = 'PAY-'.now()->format('Ymd').'-'.str_pad((string) (self::max('id') + 1), 4, '0', STR_PAD_LEFT);
            }
            if ($payment->direction === null) {
                $payment->direction = $payment->party_type === 'customer' ? Transaction::TYPE_IN : Transaction::TYPE_OUT;
            }
            if ($payment->user_id === null) {
                $payment->user_id = auth()->id();
            }
        });

        static::saved(function (self $payment): void {
            $payment->syncEffects();
        });

        static::deleted(function (self $payment): void {
            $ref = $payment->reference;
            app(LedgerService::class)->removeTransactionsFor($payment);
            if ($ref) {
                $payment->recalculateReferencePaidAmount($ref);
            }
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function partyName(): string
    {
        return match ($this->party_type) {
            'customer' => Customer::find($this->party_id)?->name ?? 'Customer',
            'supplier' => Supplier::find($this->party_id)?->name ?? 'Supplier',
            default => '-',
        };
    }

    public function syncEffects(): void
    {
        DB::transaction(function (): void {
            $direction = $this->party_type === 'customer' ? Transaction::TYPE_IN : Transaction::TYPE_OUT;
            if ($this->direction !== $direction) {
                $this->updateQuietly(['direction' => $direction]);
            }

            app(LedgerService::class)->syncTransaction(
                $this,
                $this->account_id,
                $direction,
                (float) $this->amount,
                $this->date->toDateString(),
                $this->party_type === 'customer' ? 'customer_payment' : 'supplier_payment',
                "Payment {$this->payment_no} ({$this->partyName()})"
            );

            if ($this->reference) {
                $this->recalculateReferencePaidAmount($this->reference);
            }
        });
    }

    public function recalculateReferencePaidAmount(Model $ref): void
    {
        if ($ref instanceof Sale) {
            $directTx = (float) Transaction::where('reference_type', Sale::class)
                ->where('reference_id', $ref->id)
                ->sum('amount');
            $extraPayments = (float) self::where('reference_type', Sale::class)
                ->where('reference_id', $ref->id)
                ->sum('amount');
            $paid = min((float) $ref->total_amount, round($directTx + $extraPayments, 2));
            $status = $paid >= (float) $ref->total_amount ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');
            $ref->updateQuietly(['paid_amount' => $paid, 'payment_status' => $status]);
        } elseif ($ref instanceof Purchase || $ref instanceof AnimalPurchase) {
            $directTx = (float) Transaction::where('reference_type', $ref::class)
                ->where('reference_id', $ref->id)
                ->sum('amount');
            $extraPayments = (float) self::where('reference_type', $ref::class)
                ->where('reference_id', $ref->id)
                ->sum('amount');
            $paid = min((float) $ref->total_amount, round($directTx + $extraPayments, 2));
            $ref->updateQuietly(['paid_amount' => $paid]);
        }
    }
}
