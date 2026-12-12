<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Services\CostAllocationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BreedingRecord extends Model
{
    use BelongsToFarm;

    protected $fillable = [
        'animal_id', 'date', 'method', 'sire_id', 'semen_breed',
        'semen_code', 'technician', 'cost', 'expected_calving_date', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'expected_calving_date' => 'date',
            'cost' => 'decimal:2',
        ];
    }

    public static function methods(): array
    {
        return [
            'ai' => __('Artificial Insemination (AI)'),
            'natural' => __('Natural'),
        ];
    }

    public static function statuses(): array
    {
        return [
            'pending' => __('Pending'),
            'pregnant' => __('Pregnant'),
            'failed' => __('Failed'),
            'calved' => __('Calved'),
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $record): void {
            if ($record->expected_calving_date === null && $record->date) {
                $days = $record->animal?->animalType?->gestation_days ?? 283;
                $record->expected_calving_date = $record->date->copy()->addDays($days);
            }
        });

        static::saved(function (self $record): void {
            $costs = app(CostAllocationService::class);
            $costs->clearForSource($record);
            if ((float) $record->cost > 0 && $record->animal) {
                $costs->recordDirect(
                    $record->animal,
                    CostEntry::TYPE_BREEDING,
                    (float) $record->cost,
                    $record->date->toDateString(),
                    $record,
                    'Breeding ('.strtoupper($record->method).')'
                );
            }
        });

        static::deleted(function (self $record): void {
            app(CostAllocationService::class)->clearForSource($record);
        });
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function sire(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'sire_id');
    }

    public function pregnancyChecks(): HasMany
    {
        return $this->hasMany(PregnancyCheck::class);
    }

    public function births(): HasMany
    {
        return $this->hasMany(Birth::class);
    }
}
