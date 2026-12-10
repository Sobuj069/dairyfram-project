<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TreatmentMedicine extends Model
{
    protected $fillable = ['treatment_id', 'item_id', 'qty', 'unit_cost', 'total_cost'];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'total_cost' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $line): void {
            $unitCost = (float) $line->unit_cost > 0 ? (float) $line->unit_cost : (float) ($line->item?->avg_cost ?? 0);
            $line->unit_cost = $unitCost;
            $line->total_cost = round((float) $line->qty * $unitCost, 2);
        });
    }

    public function treatment(): BelongsTo
    {
        return $this->belongsTo(Treatment::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
