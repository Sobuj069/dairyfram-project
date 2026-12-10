<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnimalTransfer extends Model
{
    protected $fillable = [
        'animal_id', 'from_shed_id', 'to_shed_id', 'transfer_date', 'reason', 'user_id',
    ];

    protected function casts(): array
    {
        return ['transfer_date' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $transfer): void {
            if ($transfer->from_shed_id === null && $transfer->animal) {
                $transfer->from_shed_id = $transfer->animal->shed_id;
            }
            if ($transfer->user_id === null) {
                $transfer->user_id = auth()->id();
            }
        });

        static::created(function (self $transfer): void {
            if ($transfer->animal && $transfer->to_shed_id) {
                $transfer->animal->update(['shed_id' => $transfer->to_shed_id]);
            }
        });
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function fromShed(): BelongsTo
    {
        return $this->belongsTo(Shed::class, 'from_shed_id');
    }

    public function toShed(): BelongsTo
    {
        return $this->belongsTo(Shed::class, 'to_shed_id');
    }
}
