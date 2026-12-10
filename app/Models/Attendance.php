<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = ['employee_id', 'date', 'status', 'notes'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public static function statuses(): array
    {
        return [
            'present' => 'Present (উপস্থিত)',
            'absent' => 'Absent (অনুপস্থিত)',
            'half_day' => 'Half Day (অর্ধেক দিন)',
            'leave' => 'Leave (ছুটি)',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
