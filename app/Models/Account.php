<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    use BelongsToFarm;

    protected $fillable = ['name', 'type', 'account_no', 'bank_name', 'opening_balance', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'opening_balance' => 'decimal:2'];
    }

    public static function types(): array
    {
        return [
            'cash' => __('Cash'),
            'bank' => __('Bank'),
            'mobile_banking' => __('Mobile Banking'),
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function currentBalance(): float
    {
        $in = (float) $this->transactions()->where('type', Transaction::TYPE_IN)->sum('amount');
        $out = (float) $this->transactions()->where('type', Transaction::TYPE_OUT)->sum('amount');

        return round((float) $this->opening_balance + $in - $out, 2);
    }
}
