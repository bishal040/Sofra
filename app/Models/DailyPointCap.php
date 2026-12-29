<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Points a user earned from one rule on one day (F-10 daily caps).
 */
class DailyPointCap extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'point_rule_id',
        'date',
        'earned_points',
    ];

    protected function casts(): array
    {
        return [
            'earned_points' => 'integer',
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
}
