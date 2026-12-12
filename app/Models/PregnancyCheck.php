<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PregnancyCheck extends Model
{
    use BelongsToFarm;

    protected $fillable = [
        'breeding_record_id', 'animal_id', 'check_date', 'result', 'checked_by', 'notes',
    ];

    protected function casts(): array
    {
        return ['check_date' => 'date'];
    }

    public static function results(): array
    {
        return [
            'pregnant' => __('Pregnant'),
            'not_pregnant' => __('Not Pregnant'),
            'uncertain' => __('Uncertain'),
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $check): void {
            if ($check->result === 'pregnant') {
                $check->breedingRecord?->update(['status' => 'pregnant']);
                $check->animal?->update(['status' => Animal::STATUS_PREGNANT, 'status_date' => $check->check_date]);
            } elseif ($check->result === 'not_pregnant') {
                $check->breedingRecord?->update(['status' => 'failed']);
            }
        });
    }

    public function breedingRecord(): BelongsTo
    {
        return $this->belongsTo(BreedingRecord::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }
}
