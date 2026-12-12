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

class Vaccination extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    protected $fillable = [
        'vaccine_id', 'item_id', 'qty_used', 'target_type', 'target_id',
        'date', 'next_due_date', 'cost', 'administered_by', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'qty_used' => 'decimal:3',
            'date' => 'date',
            'next_due_date' => 'date',
            'cost' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $v): void {
            if ($v->next_due_date === null && $v->vaccine?->interval_days) {
                $v->next_due_date = $v->date->copy()->addDays($v->vaccine->interval_days);
            }
        });

        static::saved(function (self $v): void {
            $v->syncEffects();
        });

        static::deleted(function (self $v): void {
            app(InventoryService::class)->removeMovementsFor($v);
            app(CostAllocationService::class)->clearForSource($v);
        });
    }

    public function vaccine(): BelongsTo
    {
        return $this->belongsTo(Vaccine::class);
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
            $inventory = app(InventoryService::class);
            $costs = app(CostAllocationService::class);

            $inventory->removeMovementsFor($this);
            $costs->clearForSource($this);

            $date = $this->date->toDateString();
            $computedCost = (float) $this->cost;

            if ($this->item && (float) $this->qty_used > 0) {
                $unitCost = (float) $this->item->avg_cost;
                $inventory->recordMovement(
                    $this->item,
                    StockMovement::DIRECTION_OUT,
                    (float) $this->qty_used,
                    $unitCost,
                    $date,
                    $this,
                    'Vaccine: '.($this->vaccine?->name ?? '')
                );
                if ($computedCost <= 0) {
                    $computedCost = round((float) $this->qty_used * $unitCost, 2);
                    $this->updateQuietly(['cost' => $computedCost]);
                }
            }

            if ($this->target && $computedCost > 0) {
                $costs->recordDirect(
                    $this->target,
                    CostEntry::TYPE_VACCINE,
                    $computedCost,
                    $date,
                    $this,
                    'Vaccine: '.($this->vaccine?->name ?? '')
                );
            }
        });
    }
}
