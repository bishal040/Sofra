<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Post-handoff 1-5 star rating (F-15).
 */
class Rating extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_id',
        'rater_id',
        'rated_id',
        'score',
        'feedback',
        'rated_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'rated_at' => 'datetime',
        ];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    public function rater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rater_id');
    }

    public function rated(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rated_id');
    }
}
