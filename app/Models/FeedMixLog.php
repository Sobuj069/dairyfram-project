<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Services\InventoryService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class FeedMixLog extends Model
{
    use BelongsToFarm;

    protected $fillable = [
        'feed_formula_id', 'date', 'total_qty', 'total_cost', 'unit_cost', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_qty' => 'decimal:3',
            'total_cost' => 'decimal:2',
            'unit_cost' => 'decimal:4',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $log): void {
            if ($log->user_id === null) {
                $log->user_id = auth()->id();
            }
        });

        static::saved(function (self $log): void {
            $log->syncMovements();
        });

        static::deleted(function (self $log): void {
            app(InventoryService::class)->removeMovementsFor($log);
        });
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(FeedFormula::class, 'feed_formula_id');
    }

    public function syncMovements(): void
    {
        DB::transaction(function (): void {
            $this->load('formula.items.item', 'formula.outputItem');
            $inventory = app(InventoryService::class);
            $inventory->removeMovementsFor($this);

            $formula = $this->formula;
            if (! $formula || (float) $this->total_qty <= 0) {
                return;
            }

            $date = $this->date->toDateString();
            $totalCost = 0.0;

            foreach ($formula->items as $ingredient) {
                $item = $ingredient->item;
                if (! $item) {
                    continue;
                }

                $qtyUsed = round(((float) $this->total_qty * (float) $ingredient->percentage) / 100, 3);
                $unitCost = (float) $item->avg_cost;
                $totalCost += round($qtyUsed * $unitCost, 2);

                $inventory->recordMovement(
                    $item,
                    StockMovement::DIRECTION_OUT,
                    $qtyUsed,
                    $unitCost,
                    $date,
                    $this,
                    "Feed Mix: {$formula->name}"
                );
            }

            $unitCost = (float) $this->total_qty > 0 ? round($totalCost / (float) $this->total_qty, 4) : 0.0;
            $this->updateQuietly([
                'total_cost' => round($totalCost, 2),
                'unit_cost' => $unitCost,
            ]);

            if ($formula->outputItem) {
                $inventory->recordMovement(
                    $formula->outputItem,
                    StockMovement::DIRECTION_IN,
                    (float) $this->total_qty,
                    $unitCost,
                    $date,
                    $this,
                    "Produced Mix: {$formula->name}"
                );
            }
        });
    }
}
