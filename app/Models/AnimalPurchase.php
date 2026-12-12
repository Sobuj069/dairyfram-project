<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use App\Services\CostAllocationService;
use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class AnimalPurchase extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    protected $fillable = [
        'invoice_no', 'supplier_id', 'purchase_date', 'subtotal',
        'transport_cost', 'other_cost', 'total_amount', 'paid_amount',
        'account_id', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'subtotal' => 'decimal:2',
            'transport_cost' => 'decimal:2',
            'other_cost' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $purchase): void {
            if (empty($purchase->invoice_no)) {
                $purchase->invoice_no = 'AP-'.now()->format('Ymd').'-'.str_pad((string) (self::max('id') + 1), 4, '0', STR_PAD_LEFT);
            }
            if ($purchase->user_id === null) {
                $purchase->user_id = auth()->id();
            }
        });

        static::deleting(function (self $purchase): void {
            $costs = app(CostAllocationService::class);
            foreach ($purchase->items as $item) {
                $costs->clearForSource($item);
            }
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
        return $this->hasMany(AnimalPurchaseItem::class);
    }

    public function syncEffects(): void
    {
        DB::transaction(function (): void {
            $this->load('items.animalType');
            $items = $this->items;

            $subtotal = 0.0;
            foreach ($items as $item) {
                $lineTotal = round((float) $item->unit_price * max(1, (int) $item->qty), 2);
                $item->updateQuietly(['total_price' => $lineTotal]);
                $subtotal += $lineTotal;
            }

            $extraCosts = (float) $this->transport_cost + (float) $this->other_cost;
            $totalAmount = round($subtotal + $extraCosts, 2);

            $this->updateQuietly([
                'subtotal' => round($subtotal, 2),
                'total_amount' => $totalAmount,
            ]);

            $costs = app(CostAllocationService::class);
            $date = $this->purchase_date->toDateString();

            foreach ($items as $item) {
                $costs->clearForSource($item);
                $share = $subtotal > 0 ? round(($item->total_price / $subtotal) * $extraCosts, 2) : 0.0;
                $effectiveTotal = round((float) $item->total_price + $share, 2);

                $mode = $item->animalType?->tracking_mode ?? $item->tracking_mode;

                if ($mode === AnimalType::TRACKING_BATCH) {
                    $batch = $item->batch ?? Batch::create([
                        'batch_no' => $item->batch_no ?: ('BT-'.now()->format('ymd').'-'.$item->id),
                        'name' => $item->batch_name ?: ($item->animalType?->name.' Batch'),
                        'animal_type_id' => $item->animal_type_id,
                        'breed_id' => $item->breed_id,
                        'batch_type' => $item->batch_type ?: 'broiler',
                        'shed_id' => $item->shed_id,
                        'start_date' => $date,
                        'initial_qty' => max(1, (int) $item->qty),
                        'current_qty' => max(1, (int) $item->qty),
                        'cost_per_unit' => round($effectiveTotal / max(1, (int) $item->qty), 2),
                        'total_cost' => $effectiveTotal,
                        'status' => Batch::STATUS_RUNNING,
                    ]);

                    if ($item->batch_id !== $batch->id) {
                        $item->updateQuietly(['batch_id' => $batch->id]);
                    } else {
                        $batch->updateQuietly([
                            'cost_per_unit' => round($effectiveTotal / max(1, (int) $item->qty), 2),
                            'total_cost' => $effectiveTotal,
                        ]);
                    }

                    $costs->recordDirect(
                        $batch,
                        CostEntry::TYPE_PURCHASE,
                        $effectiveTotal,
                        $date,
                        $item,
                        "Animal Purchase {$this->invoice_no}"
                    );
                } else {
                    $animal = $item->animal ?? Animal::create([
                        'tag_no' => $item->tag_no ?: ('TAG-'.str_pad((string) (Animal::max('id') + 1), 4, '0', STR_PAD_LEFT)),
                        'name' => $item->name,
                        'animal_type_id' => $item->animal_type_id,
                        'breed_id' => $item->breed_id,
                        'gender' => $item->gender,
                        'category' => $item->category ?: 'cow',
                        'birth_date' => $item->birth_date,
                        'color' => $item->color,
                        'shed_id' => $item->shed_id,
                        'source' => 'purchase',
                        'purchase_price' => $effectiveTotal,
                        'purchase_date' => $date,
                        'initial_weight_kg' => $item->weight_kg,
                        'status' => Animal::STATUS_ACTIVE,
                        'status_date' => $date,
                    ]);

                    if ($item->animal_id !== $animal->id) {
                        $item->updateQuietly(['animal_id' => $animal->id]);
                    } else {
                        $animal->updateQuietly(['purchase_price' => $effectiveTotal]);
                    }

                    $costs->recordDirect(
                        $animal,
                        CostEntry::TYPE_PURCHASE,
                        $effectiveTotal,
                        $date,
                        $item,
                        "Animal Purchase {$this->invoice_no}"
                    );
                }
            }

            app(LedgerService::class)->syncTransaction(
                $this,
                $this->account_id,
                Transaction::TYPE_OUT,
                (float) $this->paid_amount,
                $date,
                'animal_purchase',
                "Animal Purchase {$this->invoice_no}"
            );
        });
    }
}
