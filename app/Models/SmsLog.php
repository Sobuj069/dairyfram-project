<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SmsLog extends Model
{
    use BelongsToFarm;

    public const STATUS_SENT = 'sent';

    public const STATUS_LOGGED = 'logged';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'farm_id',
        'recipient_phone',
        'recipient_name',
        'category',
        'related_type',
        'related_id',
        'message',
        'provider',
        'status',
        'provider_response',
        'sent_at',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_SENT => __('Sent'),
            self::STATUS_LOGGED => __('Logged'),
            self::STATUS_FAILED => __('Failed'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'milk_bill' => __('Milk Bill'),
            'reminder' => __('Farm Reminder'),
            'qurbani' => __('Qurbani'),
            'manual' => __('Manual'),
        ];
    }

    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
