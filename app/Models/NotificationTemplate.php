<?php

namespace App\Models;

use App\Enums\NotificationUrgency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Per-event notification template and urgency (F-18).
 */
class NotificationTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_type',
        'event_category',
        'urgency',
        'title_template',
        'body_template',
        'email_default',
        'sms_default',
    ];

    protected function casts(): array
    {
        return [
            'urgency' => NotificationUrgency::class,
            'email_default' => 'boolean',
            'sms_default' => 'boolean',
        ];
    }
}
