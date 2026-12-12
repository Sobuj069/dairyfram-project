<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use App\Services\CostAllocationService;
use App\Services\InventoryService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;

class Treatment extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    protected $fillable = [
        'target_type', 'target_id', 'date', 'disease', 'symptoms',
        'doctor_name', 'doctor_fee', 'medicine_cost', 'total_cost',
        'withdrawal_days', 'withdrawal_until', 'follow_up_date', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'withdrawal_until' => 'date',
            'follow_up_date' => 'date',
            'doctor_fee' => 'decimal:2',
            'medicine_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'withdrawal_days' => 'integer',
        ];
    }

    public static function statuses(): array
    {
        return [
            'ongoing' => __('Ongoing'),
            'recovered' => __('Recovered'),
            'deceased' => __('Deceased'),
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $t): void {
            if ((int) $t->withdrawal_days > 0 && $t->date) {
                $t->withdrawal_until = $t->date->copy()->addDays((int) $t->withdrawal_days);
            } elseif ((int) $t->withdrawal_days === 0) {
                $t->withdrawal_until = null;
            }
        });

        static::deleting(function (self $t): void {
            app(InventoryService::class)->removeMovementsFor($t);
            app(CostAllocationService::class)->clearForSource($t);
        });
    }

    public function target(): MorphTo
    {
        return $this->morphTo();
    }

    public function medicines(): HasMany
    {
        return $this->hasMany(TreatmentMedicine::class);
    }

    public function syncEffects(): void
    {
        DB::transaction(function (): void {
            $this->load('medicines.item', 'target');
            $inventory = app(InventoryService::class);
            $costs = app(CostAllocationService::class);

            $inventory->removeMovementsFor($this);
            $costs->clearForSource($this);

            $date = $this->date->toDateString();
            $medicineCost = 0.0;

            foreach ($this->medicines as $line) {
                $item = $line->item;
                if (! $item || (float) $line->qty <= 0) {
                    continue;
                }

                $unitCost = (float) $line->unit_cost > 0 ? (float) $line->unit_cost : (float) $item->avg_cost;
                $lineTotal = round((float) $line->qty * $unitCost, 2);

                $line->updateQuietly([
                    'unit_cost' => round($unitCost, 4),
                    'total_cost' => $lineTotal,
                ]);

                $medicineCost += $lineTotal;

                $inventory->recordMovement(
                    $item,
                    StockMovement::DIRECTION_OUT,
                    (float) $line->qty,
                    $unitCost,
                    $date,
                    $this,
                    "Treatment: {$this->disease}"
                );
            }

            $totalCost = round((float) $this->doctor_fee + $medicineCost, 2);
            $this->updateQuietly([
                'medicine_cost' => round($medicineCost, 2),
                'total_cost' => $totalCost,
            ]);

            if ($this->target && $totalCost > 0) {
                $costs->recordDirect(
                    $this->target,
                    CostEntry::TYPE_MEDICINE,
                    $totalCost,
                    $date,
                    $this,
                    "Treatment: {$this->disease}"
                );
            }
        });
    }
}
