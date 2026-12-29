<?php

namespace App\Models;

use App\Enums\ModerationFlagStatus;
use App\Enums\ModerationSeverity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Listing flagged by the ModerationEngine (F-17).
 */
class ModerationFlag extends Model
{
    use HasFactory;

    protected $fillable = [
        'food_listing_id',
        'moderation_rule_id',
        'rule_triggered',
        'details',
        'severity',
        'status',
        'decision',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'severity' => ModerationSeverity::class,
            'status' => ModerationFlagStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(FoodListing::class, 'food_listing_id');
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(ModerationRule::class, 'moderation_rule_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
