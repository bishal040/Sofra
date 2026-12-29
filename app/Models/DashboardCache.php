<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-user cached dashboard payload (F-20: 1 h TTL).
 */
class DashboardCache extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'key',
        'payload',
        'refreshed_at',
        'ttl_minutes',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'refreshed_at' => 'datetime',
            'ttl_minutes' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isFresh(): bool
    {
        return $this->refreshed_at->copy()->addMinutes($this->ttl_minutes)->isFuture();
    }
}
