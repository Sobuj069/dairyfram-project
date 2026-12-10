<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Animal extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_PREGNANT = 'pregnant';

    public const STATUS_LACTATING = 'lactating';

    public const STATUS_DRY = 'dry';

    public const STATUS_SICK = 'sick';

    public const STATUS_SOLD = 'sold';

    public const STATUS_DEAD = 'dead';

    public const STATUS_SLAUGHTERED = 'slaughtered';

    public const LIVING_STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_PREGNANT,
        self::STATUS_LACTATING,
        self::STATUS_DRY,
        self::STATUS_SICK,
    ];

    protected $fillable = [
        'tag_no', 'name', 'animal_type_id', 'breed_id', 'gender', 'category',
        'birth_date', 'color', 'photo', 'shed_id', 'source', 'mother_id',
        'father_id', 'purchase_price', 'purchase_date', 'initial_weight_kg',
        'status', 'status_date', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'purchase_date' => 'date',
            'status_date' => 'date',
            'purchase_price' => 'decimal:2',
            'initial_weight_kg' => 'decimal:2',
        ];
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_PREGNANT => 'Pregnant (গর্ভবতী)',
            self::STATUS_LACTATING => 'Lactating (দুধ দিচ্ছে)',
            self::STATUS_DRY => 'Dry (দুধ বন্ধ)',
            self::STATUS_SICK => 'Sick (অসুস্থ)',
            self::STATUS_SOLD => 'Sold (বিক্রি)',
            self::STATUS_DEAD => 'Dead (মৃত)',
            self::STATUS_SLAUGHTERED => 'Slaughtered (জবাই)',
        ];
    }

    public static function categories(): array
    {
        return [
            'cow' => 'Cow (গাভী)',
            'bull' => 'Bull (ষাঁড়)',
            'heifer' => 'Heifer (বকনা)',
            'calf' => 'Calf (বাছুর)',
            'fattening' => 'Fattening (মোটাতাজাকরণ)',
            'doe' => 'Doe (ছাগী)',
            'buck' => 'Buck (পাঁঠা)',
            'kid' => 'Kid (ছাগল বাচ্চা)',
        ];
    }

    public function scopeLiving(Builder $query): Builder
    {
        return $query->whereIn('status', self::LIVING_STATUSES);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name ? "{$this->tag_no} - {$this->name}" : $this->tag_no;
    }

    public function animalType(): BelongsTo
    {
        return $this->belongsTo(AnimalType::class);
    }

    public function breed(): BelongsTo
    {
        return $this->belongsTo(Breed::class);
    }

    public function shed(): BelongsTo
    {
        return $this->belongsTo(Shed::class);
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(self::class, 'mother_id');
    }

    public function father(): BelongsTo
    {
        return $this->belongsTo(self::class, 'father_id');
    }

    public function weights(): HasMany
    {
        return $this->hasMany(AnimalWeight::class)->orderByDesc('date');
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(AnimalTransfer::class)->orderByDesc('transfer_date');
    }

    public function milkRecords(): HasMany
    {
        return $this->hasMany(MilkRecord::class)->orderByDesc('date');
    }

    public function breedingRecords(): HasMany
    {
        return $this->hasMany(BreedingRecord::class)->orderByDesc('date');
    }

    public function costEntries(): MorphMany
    {
        return $this->morphMany(CostEntry::class, 'costable');
    }

    public function treatments(): MorphMany
    {
        return $this->morphMany(Treatment::class, 'target');
    }

    public function vaccinations(): MorphMany
    {
        return $this->morphMany(Vaccination::class, 'target');
    }

    public function saleItems(): MorphMany
    {
        return $this->morphMany(SaleItem::class, 'sellable');
    }

    public function totalCost(): float
    {
        $loggedCost = (float) $this->costEntries()->sum('amount');
        $hasPurchaseEntry = $this->costEntries()->where('cost_type', CostEntry::TYPE_PURCHASE)->exists();

        return $hasPurchaseEntry
            ? round($loggedCost, 2)
            : round($loggedCost + (float) $this->purchase_price, 2);
    }

    public function milkIncome(): float
    {
        return round((float) $this->milkRecords()
            ->selectRaw('COALESCE(SUM(total_qty * estimated_rate), 0) as total')
            ->value('total'), 2);
    }

    public function saleIncome(): float
    {
        return round((float) $this->saleItems()->sum('total_price'), 2);
    }

    public function totalRevenue(): float
    {
        return round($this->milkIncome() + $this->saleIncome(), 2);
    }

    public function netProfit(): float
    {
        return round($this->totalRevenue() - $this->totalCost(), 2);
    }

    public function latestWeightKg(): ?float
    {
        $weight = $this->weights()->value('weight_kg');

        return $weight !== null ? (float) $weight : ($this->initial_weight_kg !== null ? (float) $this->initial_weight_kg : null);
    }
}
