<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedFormulaItem extends Model
{
    protected $fillable = ['feed_formula_id', 'item_id', 'percentage'];

    protected function casts(): array
    {
        return ['percentage' => 'decimal:2'];
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(FeedFormula::class, 'feed_formula_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
