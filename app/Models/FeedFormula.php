<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeedFormula extends Model
{
    protected $fillable = ['name', 'output_item_id', 'animal_type_id', 'notes', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function outputItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'output_item_id');
    }

    public function animalType(): BelongsTo
    {
        return $this->belongsTo(AnimalType::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeedFormulaItem::class);
    }

    public function mixLogs(): HasMany
    {
        return $this->hasMany(FeedMixLog::class);
    }
}
