<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnimalPurchaseItem extends Model
{
    protected $fillable = [
        'animal_purchase_id', 'animal_type_id', 'breed_id', 'shed_id',
        'tracking_mode', 'tag_no', 'name', 'gender', 'category', 'birth_date',
        'color', 'weight_kg', 'batch_no', 'batch_name', 'batch_type',
        'qty', 'unit_price', 'total_price', 'animal_id', 'batch_id',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'weight_kg' => 'decimal:2',
            'qty' => 'integer',
            'unit_price' => 'decimal:2',
            'total_price' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $line): void {
            $line->total_price = round((float) $line->unit_price * max(1, (int) $line->qty), 2);
        });
    }

    public function animalPurchase(): BelongsTo
    {
        return $this->belongsTo(AnimalPurchase::class);
    }

    public function animalType(): BelongsTo
    {
        return $this->belongsTo(AnimalType::class);
    }

    public function breed(): BelongsTo
    {
        return $this->belongsTo(Breed::class);
    }

    public function shed(): BelongsTo
    {
        return $this->belongsTo(Shed::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }
}
