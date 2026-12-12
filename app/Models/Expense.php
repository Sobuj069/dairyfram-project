<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use App\Services\CostAllocationService;
use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Expense extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    protected $fillable = [
        'expense_category_id', 'date', 'title', 'amount', 'account_id',
        'allocation_type', 'allocation_id', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public static function allocationTypes(): array
    {
        return [
            'farm_overhead' => __('Farm Overhead (All Active Livestock)'),
            'shed' => __('Specific Shed'),
            'animal_type' => __('Animal Type'),
            'animal' => __('Specific Animal'),
            'batch' => __('Specific Batch'),
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $expense): void {
            if ($expense->user_id === null) {
                $expense->user_id = auth()->id();
            }
        });

        static::saved(function (self $expense): void {
            $expense->syncEffects();
        });

        static::deleted(function (self $expense): void {
            app(CostAllocationService::class)->clearForSource($expense);
            app(LedgerService::class)->removeTransactionsFor($expense);
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function syncEffects(): void
    {
        DB::transaction(function (): void {
            $date = $this->date->toDateString();
            $amount = (float) $this->amount;
            $desc = ($this->category?->name ? $this->category->name.': ' : '').$this->title;

            app(LedgerService::class)->syncTransaction(
                $this,
                $this->account_id,
                Transaction::TYPE_OUT,
                $amount,
                $date,
                'expense',
                $desc
            );

            $costs = app(CostAllocationService::class);
            $costs->clearForSource($this);

            match ($this->allocation_type) {
                'animal' => ($a = Animal::find($this->allocation_id))
                    ? $costs->recordDirect($a, CostEntry::TYPE_OVERHEAD, $amount, $date, $this, $desc)
                    : $costs->allocateFarmOverhead(CostEntry::TYPE_OVERHEAD, $amount, $date, $this, $desc),
                'batch' => ($b = Batch::find($this->allocation_id))
                    ? $costs->recordDirect($b, CostEntry::TYPE_OVERHEAD, $amount, $date, $this, $desc)
                    : $costs->allocateFarmOverhead(CostEntry::TYPE_OVERHEAD, $amount, $date, $this, $desc),
                'shed' => $this->allocation_id
                    ? $costs->allocateToShed((int) $this->allocation_id, CostEntry::TYPE_OVERHEAD, $amount, $date, $this, $desc)
                    : $costs->allocateFarmOverhead(CostEntry::TYPE_OVERHEAD, $amount, $date, $this, $desc),
                'animal_type' => $this->allocation_id
                    ? $costs->allocateToAnimalType((int) $this->allocation_id, CostEntry::TYPE_OVERHEAD, $amount, $date, $this, $desc)
                    : $costs->allocateFarmOverhead(CostEntry::TYPE_OVERHEAD, $amount, $date, $this, $desc),
                default => $costs->allocateFarmOverhead(CostEntry::TYPE_OVERHEAD, $amount, $date, $this, $desc),
            };
        });
    }
}
