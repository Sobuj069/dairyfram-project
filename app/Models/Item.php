<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use BelongsToFarm;

    public const TYPE_FEED = 'feed';

    public const TYPE_MEDICINE = 'medicine';

    public const TYPE_EQUIPMENT = 'equipment';

    public const TYPE_PRODUCT = 'product';

    protected $fillable = [
        'name', 'sku', 'type', 'unit_id', 'current_stock',
        'avg_cost', 'reorder_level', 'expiry_date', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'current_stock' => 'decimal:3',
            'avg_cost' => 'decimal:4',
            'reorder_level' => 'decimal:3',
            'expiry_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public static function types(): array
    {
        return [
            self::TYPE_FEED => __('Feed'),
            self::TYPE_MEDICINE => __('Medicine / Vaccine'),
            self::TYPE_EQUIPMENT => __('Equipment'),
            self::TYPE_PRODUCT => __('Product'),
        ];
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('current_stock', '<=', 'reorder_level')
            ->where('reorder_level', '>', 0);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->orderByDesc('date')->orderByDesc('id');
    }

    public function getDisplayNameAttribute(): string
    {
        $unit = $this->unit?->short_name ?? '';

        return "{$this->name} ({$this->current_stock} {$unit})";
    }
}
