<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Birth extends Model
{
    use BelongsToFarm;

    protected $fillable = [
        'breeding_record_id', 'mother_id', 'birth_date', 'calf_tag_no', 'calf_name',
        'calf_gender', 'birth_weight_kg', 'calf_breed_id', 'calf_shed_id',
        'status', 'child_animal_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'birth_weight_kg' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $birth): void {
            $mother = $birth->mother;
            if (! $mother) {
                return;
            }

            $birth->breedingRecord?->update(['status' => 'calved']);

            if ($mother->animalType?->produces_milk) {
                $mother->update([
                    'status' => Animal::STATUS_LACTATING,
                    'status_date' => $birth->birth_date,
                ]);
            }

            if ($birth->status === 'alive' && $birth->child_animal_id === null) {
                $isGoat = strtolower((string) $mother->animalType?->name) === 'goat';
                $child = Animal::create([
                    'tag_no' => $birth->calf_tag_no ?: ('CALF-'.str_pad((string) (Animal::max('id') + 1), 4, '0', STR_PAD_LEFT)),
                    'name' => $birth->calf_name,
                    'animal_type_id' => $mother->animal_type_id,
                    'breed_id' => $birth->calf_breed_id ?? $mother->breed_id,
                    'gender' => $birth->calf_gender,
                    'category' => $isGoat ? 'kid' : 'calf',
                    'birth_date' => $birth->birth_date,
                    'shed_id' => $birth->calf_shed_id ?? $mother->shed_id,
                    'source' => 'birth',
                    'mother_id' => $mother->id,
                    'father_id' => $birth->breedingRecord?->sire_id,
                    'initial_weight_kg' => $birth->birth_weight_kg,
                    'status' => Animal::STATUS_ACTIVE,
                    'status_date' => $birth->birth_date,
                ]);

                $birth->updateQuietly(['child_animal_id' => $child->id]);
            }
        });
    }

    public function breedingRecord(): BelongsTo
    {
        return $this->belongsTo(BreedingRecord::class);
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'mother_id');
    }

    public function childAnimal(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'child_animal_id');
    }

    public function calfBreed(): BelongsTo
    {
        return $this->belongsTo(Breed::class, 'calf_breed_id');
    }

    public function calfShed(): BelongsTo
    {
        return $this->belongsTo(Shed::class, 'calf_shed_id');
    }
}
