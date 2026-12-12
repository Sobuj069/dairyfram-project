<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MilkDelivery extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    protected $fillable = [
        'customer_id', 'date', 'morning_qty', 'evening_qty', 'total_qty',
        'rate_per_litre', 'total_amount', 'sale_id', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'morning_qty' => 'decimal:2',
            'evening_qty' => 'decimal:2',
            'total_qty' => 'decimal:2',
            'rate_per_litre' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $delivery): void {
            if ($delivery->user_id === null) {
                $delivery->user_id = auth()->id();
            }
        });

        static::saving(function (self $delivery): void {
            $delivery->total_qty = round((float) $delivery->morning_qty + (float) $delivery->evening_qty, 2);

            if ((float) $delivery->rate_per_litre <= 0) {
                $delivery->rate_per_litre = FarmSetting::current()->default_milk_price;
            }

            $delivery->total_amount = round((float) $delivery->total_qty * (float) $delivery->rate_per_litre, 2);
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
