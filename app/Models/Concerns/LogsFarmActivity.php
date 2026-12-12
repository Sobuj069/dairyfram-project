<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Shared activity-log configuration for farm models.
 */
trait LogsFarmActivity
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        $options = LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('farm');

        if (property_exists($this, 'activityLogExcept') && is_array($this->activityLogExcept)) {
            $options->logExcept($this->activityLogExcept);
        }

        return $options;
    }
}
