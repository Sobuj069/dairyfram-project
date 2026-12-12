<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use App\Models\Concerns\LogsFarmActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use BelongsToFarm;
    use LogsFarmActivity;

    protected $fillable = [
        'name', 'phone', 'designation', 'shed_id', 'join_date',
        'monthly_salary', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'join_date' => 'date',
            'monthly_salary' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function shed(): BelongsTo
    {
        return $this->belongsTo(Shed::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function salaryPayments(): HasMany
    {
        return $this->hasMany(SalaryPayment::class);
    }

    public function advances(): HasMany
    {
        return $this->hasMany(EmployeeAdvance::class)->orderBy('date');
    }

    public function openAdvanceBalance(): float
    {
        return round((float) $this->advances()
            ->whereIn('status', [EmployeeAdvance::STATUS_OPEN, EmployeeAdvance::STATUS_PARTIAL])
            ->selectRaw('COALESCE(SUM(amount - recovered_amount), 0) as balance')
            ->value('balance'), 2);
    }
}
