<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Sale extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    protected $fillable = [
        'invoice_no', 'customer_id', 'sale_date', 'sale_category',
        'subtotal', 'discount', 'total_amount', 'paid_amount',
        'account_id', 'payment_status', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public static function categories(): array
    {
        return [
            'milk' => __('Milk'),
            'egg' => __('Egg'),
            'animal' => __('Animal'),
            'poultry' => __('Poultry / Duck'),
            'manure' => __('Manure / Compost'),
            'mixed' => __('Mixed'),
        ];
    }

    public static function paymentStatuses(): array
    {
        return [
            'paid' => __('Paid'),
            'partial' => __('Partial'),
            'unpaid' => __('Unpaid'),
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $sale): void {
            if (empty($sale->invoice_no)) {
                $sale->invoice_no = 'INV-'.now()->format('Ymd').'-'.str_pad((string) (self::max('id') + 1), 4, '0', STR_PAD_LEFT);
            }
            if ($sale->user_id === null) {
                $sale->user_id = auth()->id();
            }
        });

        static::deleting(function (self $sale): void {
            $batchIds = $sale->items()->where('sellable_type', Batch::class)->pluck('sellable_id')->filter()->unique();
            $animalIds = $sale->items()->where('sellable_type', Animal::class)->pluck('sellable_id')->filter()->unique();

            $sale->items()->delete();
            app(LedgerService::class)->removeTransactionsFor($sale);

            foreach ($batchIds as $batchId) {
                Batch::find($batchId)?->recalculateQty();
            }
            foreach ($animalIds as $animalId) {
                Animal::where('id', $animalId)->where('status', Animal::STATUS_SOLD)->update([
                    'status' => Animal::STATUS_ACTIVE,
                ]);
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function getDueAmountAttribute(): float
    {
        return max(0.0, round((float) $this->total_amount - (float) $this->paid_amount, 2));
    }

    public function syncEffects(): void
    {
        DB::transaction(function (): void {
            $this->load('items');
            $subtotal = 0.0;

            foreach ($this->items as $line) {
                $lineTotal = round((float) $line->qty * (float) $line->unit_price, 2);
                $line->updateQuietly(['total_price' => $lineTotal]);
                $subtotal += $lineTotal;

                if ($line->item_type === 'animal' && $line->sellable_id) {
                    $line->updateQuietly(['sellable_type' => Animal::class]);
                    Animal::where('id', $line->sellable_id)->update([
                        'status' => Animal::STATUS_SOLD,
                        'status_date' => $this->sale_date,
                    ]);
                } elseif ($line->item_type === 'batch' && $line->sellable_id) {
                    $line->updateQuietly(['sellable_type' => Batch::class]);
                    Batch::find($line->sellable_id)?->recalculateQty();
                }
            }

            $total = max(0.0, round($subtotal - (float) $this->discount, 2));
            $paid = min($total, max(0.0, (float) $this->paid_amount));
            $status = $paid >= $total && $total > 0 ? 'paid' : ($paid > 0 ? 'partial' : ($total == 0 ? 'paid' : 'unpaid'));

            $this->updateQuietly([
                'subtotal' => round($subtotal, 2),
                'total_amount' => $total,
                'paid_amount' => $paid,
                'payment_status' => $status,
            ]);

            app(LedgerService::class)->syncTransaction(
                $this,
                $this->account_id,
                Transaction::TYPE_IN,
                $paid,
                $this->sale_date->toDateString(),
                'sale_'.$this->sale_category,
                "Sale {$this->invoice_no}"
            );
        });
    }
}
