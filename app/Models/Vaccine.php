<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vaccine extends Model
{
    protected $fillable = ['name', 'animal_type_id', 'interval_days', 'dosage', 'notes', 'is_active'];

    protected function casts(): array
    {
        return [
            'interval_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function animalType(): BelongsTo
    {
        return $this->belongsTo(AnimalType::class);
    }
}
