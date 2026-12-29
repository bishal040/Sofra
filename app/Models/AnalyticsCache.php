<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Cached admin analytics for a date range (F-21).
 */
class AnalyticsCache extends Model
{
    use HasFactory;

    protected $fillable = [
        'start_date',
        'end_date',
        'payload',
        'refreshed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'refreshed_at' => 'datetime',
        ];
    }
}
