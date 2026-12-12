<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HeatRecord extends Model
{
    use BelongsToFarm;

    protected $fillable = ['animal_id', 'date', 'symptoms', 'notes'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }
}
