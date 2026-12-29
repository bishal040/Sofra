<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rolling reputation with exponential decay (F-15).
 */
class ReputationScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'score',
        'rating_count',
        'flagged',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'rating_count' => 'integer',
            'flagged' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
