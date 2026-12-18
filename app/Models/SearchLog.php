<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit of a search request incl. its duration (F-04, NFR-2).
 */
class SearchLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'keywords',
        'filters',
        'radius_km',
        'min_quantity',
        'min_remaining_minutes',
        'override_allergens',
        'page',
        'result_count',
        'duration_ms',
        'searched_at',
    ];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'override_allergens' => 'boolean',
            'searched_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
