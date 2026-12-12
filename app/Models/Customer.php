<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    protected $fillable = [
        'name', 'phone', 'email', 'address', 'type',
        'opening_balance', 'note', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'opening_balance' => 'decimal:2'];
    }

    public static function types(): array
    {
        return [
            'retail' => __('Retail'),
            'wholesale' => __('Wholesale'),
            'milk_daily' => __('Daily Milk Buyer'),
            'other' => __('Other'),
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function milkDeliveries(): HasMany
    {
        return $this->hasMany(MilkDelivery::class);
    }

    public function currentReceivable(): float
    {
        $salesDue = (float) $this->sales()
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as due')
            ->value('due');
        $unlinkedPaid = (float) Payment::query()
            ->where('party_type', 'customer')
            ->where('party_id', $this->id)
            ->whereNull('reference_type')
            ->sum('amount');

        return round((float) $this->opening_balance + $salesDue - $unlinkedPaid, 2);
    }
}
