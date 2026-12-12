<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MilkRecord extends Model
{
    use BelongsToFarm;

    protected $fillable = [
        'animal_id', 'date', 'morning_qty', 'evening_qty', 'total_qty',
        'fat_percent', 'estimated_rate', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'morning_qty' => 'decimal:2',
            'evening_qty' => 'decimal:2',
            'total_qty' => 'decimal:2',
            'fat_percent' => 'decimal:2',
            'estimated_rate' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $record): void {
            $record->total_qty = round((float) $record->morning_qty + (float) $record->evening_qty, 2);
            if ((float) $record->estimated_rate <= 0) {
                $record->estimated_rate = FarmSetting::current()->default_milk_price;
            }
        });
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }
}
