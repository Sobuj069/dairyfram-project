<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EggRecord extends Model
{
    use BelongsToFarm;

    protected $fillable = [
        'batch_id', 'date', 'good_qty', 'broken_qty', 'total_qty', 'estimated_rate', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'good_qty' => 'integer',
            'broken_qty' => 'integer',
            'total_qty' => 'integer',
            'estimated_rate' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $record): void {
            $record->total_qty = (int) $record->good_qty + (int) $record->broken_qty;
            if ((float) $record->estimated_rate <= 0) {
                $record->estimated_rate = FarmSetting::current()->default_egg_price;
            }
        });
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }
}
