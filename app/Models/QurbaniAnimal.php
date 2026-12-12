<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class QurbaniAnimal extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_BOOKED = 'booked';

    public const STATUS_SOLD = 'sold';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'farm_id',
        'animal_id',
        'season_year',
        'season_label',
        'teeth_count',
        'live_weight_kg',
        'asking_price',
        'min_price',
        'agreed_price',
        'advance_amount',
        'customer_id',
        'account_id',
        'booking_date',
        'delivery_date',
        'sale_id',
        'status',
        'notes',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'season_year' => 'integer',
            'live_weight_kg' => 'decimal:2',
            'asking_price' => 'decimal:2',
            'min_price' => 'decimal:2',
            'agreed_price' => 'decimal:2',
            'advance_amount' => 'decimal:2',
            'booking_date' => 'date',
            'delivery_date' => 'date',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_AVAILABLE => __('Available'),
            self::STATUS_BOOKED => __('Booked'),
            self::STATUS_SOLD => __('Sold'),
            self::STATUS_CANCELLED => __('Cancelled'),
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $entry): void {
            if ($entry->user_id === null) {
                $entry->user_id = auth()->id();
            }

            if (empty($entry->season_label)) {
                $entry->season_label = "Qurbani {$entry->season_year}";
            }
        });

        static::saved(function (self $entry): void {
            $entry->syncBookingTransaction();
        });

        static::deleted(function (self $entry): void {
            app(LedgerService::class)->removeTransactionsFor($entry);
        });
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function dueAmount(): float
    {
        $price = (float) ($this->agreed_price > 0 ? $this->agreed_price : $this->asking_price);

        return max(0.0, round($price - (float) $this->advance_amount, 2));
    }

    public function estimatedProfit(): float
    {
        $price = (float) ($this->agreed_price > 0 ? $this->agreed_price : $this->asking_price);
        $cost = $this->animal ? $this->animal->totalCost() : 0.0;

        return round($price - $cost, 2);
    }

    public function syncBookingTransaction(): void
    {
        DB::transaction(function (): void {
            $ledger = app(LedgerService::class);

            if (
                $this->status === self::STATUS_BOOKED
                && $this->sale_id === null
                && (float) $this->advance_amount > 0
                && $this->account_id !== null
            ) {
                $tag = $this->animal?->tag_no ?? "#{$this->animal_id}";
                $buyer = $this->customer?->name ?? __('Customer');
                $date = ($this->booking_date ?? now())->toDateString();

                $ledger->syncTransaction(
                    $this,
                    $this->account_id,
                    Transaction::TYPE_IN,
                    (float) $this->advance_amount,
                    $date,
                    'qurbani_booking',
                    "Qurbani Advance ({$tag}) - {$buyer}"
                );

                return;
            }

            $ledger->removeTransactionsFor($this);
        });
    }
}
