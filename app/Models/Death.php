<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Death extends Model
{
    use BelongsToFarm;

    protected $fillable = ['target_type', 'target_id', 'date', 'qty', 'cause', 'notes'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'qty' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $death): void {
            if ($death->target instanceof Animal) {
                $death->target->update([
                    'status' => Animal::STATUS_DEAD,
                    'status_date' => $death->date,
                ]);
            } elseif ($death->target instanceof Batch) {
                $death->target->recalculateQty();
            }
        });

        static::deleted(function (self $death): void {
            if ($death->target instanceof Batch) {
                $death->target->recalculateQty();
            }
        });
    }

    public function target(): MorphTo
    {
        return $this->morphTo();
    }
}
