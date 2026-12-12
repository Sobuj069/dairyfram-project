<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CostEntry extends Model
{
    use BelongsToFarm;

    public const TYPE_PURCHASE = 'purchase';

    public const TYPE_FEED = 'feed';

    public const TYPE_MEDICINE = 'medicine';

    public const TYPE_VACCINE = 'vaccine';

    public const TYPE_BREEDING = 'breeding';

    public const TYPE_LABOR = 'labor';

    public const TYPE_OVERHEAD = 'overhead';

    public const TYPE_OTHER = 'other';

    protected $fillable = [
        'costable_type', 'costable_id', 'cost_type', 'amount',
        'date', 'description', 'source_type', 'source_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date' => 'date',
        ];
    }

    public static function costTypes(): array
    {
        return [
            self::TYPE_PURCHASE => __('Purchase'),
            self::TYPE_FEED => __('Feed'),
            self::TYPE_MEDICINE => __('Medicine'),
            self::TYPE_VACCINE => __('Vaccine'),
            self::TYPE_BREEDING => __('Breeding'),
            self::TYPE_LABOR => __('Labor'),
            self::TYPE_OVERHEAD => __('Overhead'),
            self::TYPE_OTHER => __('Other'),
        ];
    }

    public function costable(): MorphTo
    {
        return $this->morphTo();
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
