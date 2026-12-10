<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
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
            'retail' => 'খুচরা',
            'wholesale' => 'পাইকারি',
            'milk_daily' => 'দৈনিক দুধ ক্রেতা',
            'other' => 'অন্যান্য',
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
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
