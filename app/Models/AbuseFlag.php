<?php

namespace App\Models;

use App\Enums\AbuseFlagStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Raised when a point award fails an anti-abuse check (F-10).
 */
class AbuseFlag extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'point_transaction_id',
        'reason',
        'severity',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => AbuseFlagStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PointTransaction::class, 'point_transaction_id');
    }
}
