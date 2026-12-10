<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchDailyRecord extends Model
{
    protected $fillable = [
        'batch_id', 'date', 'mortality', 'feed_kg', 'avg_weight_kg',
        'eggs_good', 'eggs_broken', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'mortality' => 'integer',
            'feed_kg' => 'decimal:2',
            'avg_weight_kg' => 'decimal:3',
            'eggs_good' => 'integer',
            'eggs_broken' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $record): void {
            $record->batch?->recalculateQty();

            if (($record->eggs_good + $record->eggs_broken) > 0) {
                EggRecord::updateOrCreate(
                    ['batch_id' => $record->batch_id, 'date' => $record->date->toDateString()],
                    [
                        'good_qty' => $record->eggs_good,
                        'broken_qty' => $record->eggs_broken,
                        'total_qty' => $record->eggs_good + $record->eggs_broken,
                        'estimated_rate' => FarmSetting::current()->default_egg_price,
                    ]
                );
            }
        });

        static::deleted(function (self $record): void {
            $record->batch?->recalculateQty();
        });
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }
}
