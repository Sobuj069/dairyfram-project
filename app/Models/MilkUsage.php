<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MilkUsage extends Model
{
    protected $fillable = ['date', 'usage_type', 'qty', 'notes'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'qty' => 'decimal:2',
        ];
    }

    public static function usageTypes(): array
    {
        return [
            'calf_feeding' => __('Calf Feeding'),
            'farm_use' => __('Farm / Home Use'),
            'spoilage' => __('Spoilage'),
            'processing' => __('Processing'),
        ];
    }
}
