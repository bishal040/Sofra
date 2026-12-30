<?php

namespace App\Models;

use App\Enums\DeliveryState;
use App\Enums\NotificationUrgency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * In-app notification; external channels tracked by delivery_state (F-18).
 */
class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'event_category',
        'urgency',
        'title',
        'body',
        'url',
        'channels',
        'delivery_state',
        'read',
        'queued_at',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'channels' => 'array',
            'urgency' => NotificationUrgency::class,
            'delivery_state' => DeliveryState::class,
            'read' => 'boolean',
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }
}
