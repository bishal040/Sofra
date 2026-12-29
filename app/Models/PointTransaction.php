<?php

namespace App\Models;

use App\Enums\PointStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only point ledger row (F-10).
 */
class PointTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'point_rule_id',
        'claim_id',
        'points',
        'status',
        'reason',
        'event_key',
        'original_transaction_id',
        'decision_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'status' => PointStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(PointRule::class, 'point_rule_id');
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    public function original(): BelongsTo
    {
        return $this->belongsTo(PointTransaction::class, 'original_transaction_id');
    }

    public function scopeEffective(Builder $query): Builder
    {
        return $query->whereIn('status', PointStatus::effectiveValues());
    }
}
