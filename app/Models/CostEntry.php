<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CostEntry extends Model
{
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
            self::TYPE_PURCHASE => 'Purchase (ক্রয়)',
            self::TYPE_FEED => 'Feed (খাবার)',
            self::TYPE_MEDICINE => 'Medicine (ওষুধ)',
            self::TYPE_VACCINE => 'Vaccine (টিকা)',
            self::TYPE_BREEDING => 'Breeding (প্রজনন)',
            self::TYPE_LABOR => 'Labor (শ্রম)',
            self::TYPE_OVERHEAD => 'Overhead (সাধারণ)',
            self::TYPE_OTHER => 'Other (অন্যান্য)',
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
