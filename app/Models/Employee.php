<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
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
}
