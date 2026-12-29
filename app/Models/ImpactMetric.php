<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Snapshot of a donor's computed impact (F-20).
 */
class ImpactMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'donation_count',
        'total_quantity',
        'food_saved_kg',
        'co2_saved_kg',
        'meals',
        'current_streak',
        'longest_streak',
        'average_ratio',
        'percentile',
    ];

    protected function casts(): array
    {
        return [
            'total_quantity' => 'float',
            'food_saved_kg' => 'float',
            'co2_saved_kg' => 'float',
            'meals' => 'float',
            'average_ratio' => 'float',
            'percentile' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
