<?php

namespace App\Models\Concerns;

use App\Models\Farm;
use App\Support\FarmContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToFarm
{
    public function initializeBelongsToFarm(): void
    {
        if (! in_array('farm_id', $this->fillable, true)) {
            $this->fillable[] = 'farm_id';
        }
    }

    protected static function bootBelongsToFarm(): void
    {
        static::creating(function (Model $model): void {
            if ($model->getAttribute('farm_id') === null) {
                $farmId = FarmContext::currentIdForCreate();
                if ($farmId !== null) {
                    $model->setAttribute('farm_id', $farmId);
                }
            }
        });

        static::addGlobalScope('farm', function (Builder $builder): void {
            $visible = FarmContext::visibleFarmIds();
            if ($visible === null) {
                return;
            }

            $builder->whereIn($builder->getModel()->qualifyColumn('farm_id'), $visible);
        });
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }
}
