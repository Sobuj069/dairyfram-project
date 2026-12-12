<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use BelongsToFarm;

    protected $fillable = [
        'name', 'company', 'phone', 'email', 'address', 'type',
        'opening_balance', 'note', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'opening_balance' => 'decimal:2'];
    }

    public static function types(): array
    {
        return [
            'animal' => __('Animal / Livestock'),
            'feed' => __('Feed'),
            'medicine' => __('Medicine'),
            'equipment' => __('Equipment'),
            'other' => __('Other'),
        ];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function animalPurchases(): HasMany
    {
        return $this->hasMany(AnimalPurchase::class);
    }

    public function currentPayable(): float
    {
        $apDue = (float) $this->animalPurchases()
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as due')
            ->value('due');
        $prDue = (float) $this->purchases()
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as due')
            ->value('due');
        $unlinkedPaid = (float) Payment::query()
            ->where('party_type', 'supplier')
            ->where('party_id', $this->id)
            ->whereNull('reference_type')
            ->sum('amount');

        return round((float) $this->opening_balance + $apDue + $prDue - $unlinkedPaid, 2);
    }
}
