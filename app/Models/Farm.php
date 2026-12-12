<?php

namespace App\Models;

use App\Models\Concerns\LogsFarmActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Farm extends Model
{
    use LogsFarmActivity;

    /**
     * Tables carrying farm_id for legacy backfill when creating the default farm.
     *
     * @var list<string>
     */
    private const FARM_SCOPED_TABLES = [
        'sheds',
        'accounts',
        'suppliers',
        'customers',
        'animals',
        'batches',
        'animal_purchases',
        'items',
        'stock_movements',
        'purchases',
        'feed_mix_logs',
        'feed_consumptions',
        'cost_entries',
        'vaccinations',
        'treatments',
        'deaths',
        'heat_records',
        'breeding_records',
        'pregnancy_checks',
        'births',
        'milk_records',
        'milk_usages',
        'egg_records',
        'milk_deliveries',
        'sales',
        'payments',
        'expenses',
        'employees',
        'employee_advances',
        'salary_sheets',
        'salary_payments',
        'transactions',
        'capital_entries',
        'loans',
        'loan_payments',
        'qurbani_animals',
        'sms_logs',
    ];

    protected $fillable = [
        'name',
        'code',
        'phone',
        'email',
        'address',
        'currency_symbol',
        'default_milk_price',
        'default_egg_price',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'default_milk_price' => 'decimal:2',
            'default_egg_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function sheds(): HasMany
    {
        return $this->hasMany(Shed::class);
    }

    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    /**
     * Ensure at least one default farm exists and backfill unassigned legacy records.
     */
    public static function ensureDefault(): ?self
    {
        if (! Schema::hasTable('farms')) {
            return null;
        }

        $existing = self::query()->where('is_active', true)->orderBy('id')->first()
            ?? self::query()->orderBy('id')->first();

        if ($existing !== null) {
            return $existing;
        }

        $settings = Schema::hasTable('farm_settings') ? FarmSetting::query()->first() : null;

        $farm = self::create([
            'name' => $settings?->farm_name ?: 'Dairy Farm',
            'code' => 'FARM-01',
            'phone' => $settings?->phone,
            'email' => $settings?->email,
            'address' => $settings?->address,
            'currency_symbol' => $settings?->currency_symbol ?: '৳',
            'default_milk_price' => $settings?->default_milk_price ?? 70,
            'default_egg_price' => $settings?->default_egg_price ?? 12,
            'is_active' => true,
        ]);

        self::backfillUnassignedRecords($farm->id);

        return $farm;
    }

    public static function defaultId(): ?int
    {
        return self::ensureDefault()?->id;
    }

    private static function backfillUnassignedRecords(int $farmId): void
    {
        foreach (self::FARM_SCOPED_TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'farm_id')) {
                DB::table($table)->whereNull('farm_id')->update(['farm_id' => $farmId]);
            }
        }
    }
}
