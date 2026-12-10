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
            'calf_feeding' => 'Calf Feeding (বাছুরকে খাওয়ানো)',
            'farm_use' => 'Farm / Home Use (নিজের ব্যবহার)',
            'spoilage' => 'Spoilage (নষ্ট)',
            'processing' => 'Processing (দই/ঘি তৈরি)',
        ];
    }
}
