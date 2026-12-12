<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class CapitalEntry extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    public const TYPE_INVESTMENT = 'investment';

    public const TYPE_WITHDRAWAL = 'withdrawal';

    protected $fillable = [
        'account_id', 'date', 'type', 'amount', 'partner_name', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function types(): array
    {
        return [
            self::TYPE_INVESTMENT => __('Capital Investment'),
            self::TYPE_WITHDRAWAL => __('Owner Withdrawal'),
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $entry): void {
            if ($entry->user_id === null) {
                $entry->user_id = auth()->id();
            }
        });

        static::saved(function (self $entry): void {
            $entry->syncEffects();
        });

        static::deleted(function (self $entry): void {
            app(LedgerService::class)->removeTransactionsFor($entry);
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function syncEffects(): void
    {
        DB::transaction(function (): void {
            $isInvestment = $this->type === self::TYPE_INVESTMENT;
            $label = $isInvestment ? 'Capital Investment' : 'Owner Withdrawal';
            $partner = $this->partner_name ? " ({$this->partner_name})" : '';

            app(LedgerService::class)->syncTransaction(
                $this,
                $this->account_id,
                $isInvestment ? Transaction::TYPE_IN : Transaction::TYPE_OUT,
                (float) $this->amount,
                $this->date->toDateString(),
                $isInvestment ? 'capital_investment' : 'capital_withdrawal',
                "{$label}{$partner}"
            );
        });
    }
}
