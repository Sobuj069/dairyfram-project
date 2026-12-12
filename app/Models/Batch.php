<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Batch extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    public const STATUS_RUNNING = 'running';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'batch_no', 'name', 'animal_type_id', 'breed_id', 'batch_type', 'shed_id',
        'start_date', 'initial_qty', 'current_qty', 'cost_per_unit', 'total_cost',
        'status', 'closed_date', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'closed_date' => 'date',
            'initial_qty' => 'integer',
            'current_qty' => 'integer',
            'cost_per_unit' => 'decimal:2',
            'total_cost' => 'decimal:2',
        ];
    }

    public static function batchTypes(): array
    {
        return [
            'broiler' => __('Broiler'),
            'layer' => __('Layer'),
            'sonali' => __('Sonali / Deshi'),
            'duck' => __('Duck'),
            'other' => __('Other'),
        ];
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_RUNNING => __('Running'),
            self::STATUS_CLOSED => __('Closed'),
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $batch): void {
            if ($batch->current_qty === null) {
                $batch->current_qty = $batch->initial_qty;
            }
            if ((float) $batch->total_cost <= 0 && (float) $batch->cost_per_unit > 0) {
                $batch->total_cost = round((float) $batch->cost_per_unit * (int) $batch->initial_qty, 2);
            }
        });
    }

    public function getDisplayNameAttribute(): string
    {
        return "{$this->batch_no} - {$this->name}";
    }

    public function animalType(): BelongsTo
    {
        return $this->belongsTo(AnimalType::class);
    }

    public function breed(): BelongsTo
    {
        return $this->belongsTo(Breed::class);
    }

    public function shed(): BelongsTo
    {
        return $this->belongsTo(Shed::class);
    }

    public function dailyRecords(): HasMany
    {
        return $this->hasMany(BatchDailyRecord::class)->orderByDesc('date');
    }

    public function eggRecords(): HasMany
    {
        return $this->hasMany(EggRecord::class)->orderByDesc('date');
    }

    public function costEntries(): MorphMany
    {
        return $this->morphMany(CostEntry::class, 'costable');
    }

    public function saleItems(): MorphMany
    {
        return $this->morphMany(SaleItem::class, 'sellable');
    }

    public function deaths(): MorphMany
    {
        return $this->morphMany(Death::class, 'target');
    }

    public function recalculateQty(): void
    {
        $dailyMortality = (int) $this->dailyRecords()->sum('mortality');
        $otherDeaths = (int) $this->deaths()->sum('qty');
        $soldQty = (float) $this->saleItems()->where('item_type', 'batch')->sum('qty');

        $current = max(0, (int) $this->initial_qty - $dailyMortality - $otherDeaths - (int) round($soldQty));

        $updates = ['current_qty' => $current];
        if ($current === 0 && $this->status === self::STATUS_RUNNING) {
            $updates['status'] = self::STATUS_CLOSED;
            $updates['closed_date'] = $this->closed_date ?? now()->toDateString();
        }

        $this->updateQuietly($updates);
    }

    public function totalMortality(): int
    {
        return (int) $this->dailyRecords()->sum('mortality') + (int) $this->deaths()->sum('qty');
    }

    public function mortalityRate(): float
    {
        if ($this->initial_qty <= 0) {
            return 0.0;
        }

        return round(($this->totalMortality() / $this->initial_qty) * 100, 2);
    }

    public function totalCost(): float
    {
        $loggedCost = (float) $this->costEntries()->sum('amount');
        $hasPurchaseEntry = $this->costEntries()->where('cost_type', CostEntry::TYPE_PURCHASE)->exists();

        return $hasPurchaseEntry
            ? round($loggedCost, 2)
            : round($loggedCost + (float) $this->total_cost, 2);
    }

    public function eggIncome(): float
    {
        return round((float) $this->eggRecords()
            ->selectRaw('COALESCE(SUM(good_qty * estimated_rate), 0) as total')
            ->value('total'), 2);
    }

    public function saleIncome(): float
    {
        return round((float) $this->saleItems()->sum('total_price'), 2);
    }

    public function totalRevenue(): float
    {
        return round($this->eggIncome() + $this->saleIncome(), 2);
    }

    public function netProfit(): float
    {
        return round($this->totalRevenue() - $this->totalCost(), 2);
    }

    public function fcr(): ?float
    {
        $totalFeedKg = (float) $this->dailyRecords()->sum('feed_kg');
        $latestAvgWeight = (float) ($this->dailyRecords()->whereNotNull('avg_weight_kg')->value('avg_weight_kg') ?? 0);

        if ($totalFeedKg <= 0 || $latestAvgWeight <= 0 || $this->current_qty <= 0) {
            return null;
        }

        $totalLiveWeight = $latestAvgWeight * $this->current_qty;

        return $totalLiveWeight > 0 ? round($totalFeedKg / $totalLiveWeight, 2) : null;
    }
}
