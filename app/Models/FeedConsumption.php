<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use App\Services\CostAllocationService;
use App\Services\InventoryService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;

class FeedConsumption extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    protected $fillable = [
        'date', 'item_id', 'qty', 'unit_cost', 'total_cost',
        'target_type', 'target_id', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'qty' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'total_cost' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $fc): void {
            if ($fc->user_id === null) {
                $fc->user_id = auth()->id();
            }
        });

        static::saved(function (self $fc): void {
            $fc->syncEffects();
        });

        static::deleted(function (self $fc): void {
            app(InventoryService::class)->removeMovementsFor($fc);
            app(CostAllocationService::class)->clearForSource($fc);
        });
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function target(): MorphTo
    {
        return $this->morphTo();
    }

    public function syncEffects(): void
    {
        DB::transaction(function (): void {
            $item = $this->item;
            if (! $item || (float) $this->qty <= 0) {
                return;
            }

            $inventory = app(InventoryService::class);
            $costs = app(CostAllocationService::class);

            $inventory->removeMovementsFor($this);
            $costs->clearForSource($this);

            $unitCost = (float) $this->unit_cost > 0 ? (float) $this->unit_cost : (float) $item->avg_cost;
            $totalCost = round((float) $this->qty * $unitCost, 2);

            $this->updateQuietly([
                'unit_cost' => round($unitCost, 4),
                'total_cost' => $totalCost,
            ]);

            $date = $this->date->toDateString();
            $inventory->recordMovement(
                $item,
                StockMovement::DIRECTION_OUT,
                (float) $this->qty,
                $unitCost,
                $date,
                $this,
                "Feed: {$item->name}"
            );

            $description = "Feed: {$item->name} ({$this->qty})";
            if ($this->target_type === Shed::class) {
                $costs->allocateToShed((int) $this->target_id, CostEntry::TYPE_FEED, $totalCost, $date, $this, $description);
            } elseif ($this->target) {
                $costs->recordDirect($this->target, CostEntry::TYPE_FEED, $totalCost, $date, $this, $description);
            }
        });
    }
}
