<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnimalType extends Model
{
    public const TRACKING_INDIVIDUAL = 'individual';

    public const TRACKING_BATCH = 'batch';

    protected $fillable = [
        'name', 'name_bn', 'tracking_mode', 'gestation_days',
        'produces_milk', 'produces_eggs', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'produces_milk' => 'boolean',
            'produces_eggs' => 'boolean',
            'is_active' => 'boolean',
            'gestation_days' => 'integer',
        ];
    }

    public static function trackingModes(): array
    {
        return [
            self::TRACKING_INDIVIDUAL => __('Individual (Per Animal)'),
            self::TRACKING_BATCH => __('Batch (Flock / Group)'),
        ];
    }

    public function breeds(): HasMany
    {
        return $this->hasMany(Breed::class);
    }

    public function sheds(): HasMany
    {
        return $this->hasMany(Shed::class);
    }

    public function isBatch(): bool
    {
        return $this->tracking_mode === self::TRACKING_BATCH;
    }
}
