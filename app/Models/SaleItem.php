<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id', 'item_type', 'sellable_type', 'sellable_id',
        'description', 'qty', 'unit', 'unit_price', 'total_price',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'total_price' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $line): void {
            $line->total_price = round((float) $line->qty * (float) $line->unit_price, 2);
        });
    }

    public static function itemTypes(): array
    {
        return [
            'milk' => 'Milk (দুধ)',
            'egg' => 'Egg (ডিম)',
            'animal' => 'Animal (গরু/ছাগল)',
            'batch' => 'Poultry Batch (মুরগি/হাঁস)',
            'manure' => 'Manure / Compost (গোবর/সার)',
            'other' => 'Other (অন্যান্য)',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function sellable(): MorphTo
    {
        return $this->morphTo();
    }
}
