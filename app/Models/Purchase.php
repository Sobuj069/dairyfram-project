<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use App\Services\InventoryService;
use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Purchase extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    protected $fillable = [
        'invoice_no', 'supplier_id', 'purchase_date', 'subtotal',
        'other_cost', 'total_amount', 'paid_amount', 'account_id',
        'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'subtotal' => 'decimal:2',
            'other_cost' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $purchase): void {
            if (empty($purchase->invoice_no)) {
                $purchase->invoice_no = 'PR-'.now()->format('Ymd').'-'.str_pad((string) (self::max('id') + 1), 4, '0', STR_PAD_LEFT);
            }
            if ($purchase->user_id === null) {
                $purchase->user_id = auth()->id();
            }
        });

        static::deleting(function (self $purchase): void {
            app(InventoryService::class)->removeMovementsFor($purchase);
            app(LedgerService::class)->removeTransactionsFor($purchase);
        });
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function syncEffects(): void
    {
        DB::transaction(function (): void {
            $this->load('items.item');
            $inventory = app(InventoryService::class);
            $inventory->removeMovementsFor($this);

            $subtotal = 0.0;
            foreach ($this->items as $line) {
                $lineTotal = round((float) $line->qty * (float) $line->unit_price, 2);
                $line->updateQuietly(['total_price' => $lineTotal]);
                $subtotal += $lineTotal;
            }

            $otherCost = (float) $this->other_cost;
            $total = round($subtotal + $otherCost, 2);
            $this->updateQuietly([
                'subtotal' => round($subtotal, 2),
                'total_amount' => $total,
            ]);

            $date = $this->purchase_date->toDateString();
            foreach ($this->items as $line) {
                if (! $line->item || (float) $line->qty <= 0) {
                    continue;
                }

                $extraShare = $subtotal > 0 ? ($line->total_price / $subtotal) * $otherCost : 0.0;
                $effectiveUnitCost = ((float) $line->total_price + $extraShare) / (float) $line->qty;

                $inventory->recordMovement(
                    $line->item,
                    StockMovement::DIRECTION_IN,
                    (float) $line->qty,
                    $effectiveUnitCost,
                    $date,
                    $this,
                    "Purchase {$this->invoice_no}"
                );

                if ($line->expiry_date) {
                    $line->item->update(['expiry_date' => $line->expiry_date]);
                }
            }

            app(LedgerService::class)->syncTransaction(
                $this,
                $this->account_id,
                Transaction::TYPE_OUT,
                (float) $this->paid_amount,
                $date,
                'inventory_purchase',
                "Purchase {$this->invoice_no}"
            );
        });
    }
}
