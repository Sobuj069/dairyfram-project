<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FarmSetting extends Model
{
    protected $fillable = [
        'farm_name', 'tagline', 'phone', 'email', 'address',
        'currency_symbol', 'default_milk_price', 'default_egg_price', 'locale',
    ];

    protected function casts(): array
    {
        return [
            'default_milk_price' => 'decimal:2',
            'default_egg_price' => 'decimal:2',
        ];
    }

    public static function current(): self
    {
        return self::firstOrCreate([], [
            'farm_name' => 'Dairy Farm',
            'currency_symbol' => '৳',
            'default_milk_price' => 70.00,
            'default_egg_price' => 12.00,
            'locale' => 'en',
        ]);
    }
}
