<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Cached top-50 leaderboard for one period/category (F-12).
 */
class LeaderboardCache extends Model
{
    use HasFactory;

    protected $fillable = [
        'period',
        'category',
        'entries',
        'refreshed_at',
    ];

    protected function casts(): array
    {
        return [
            'entries' => 'array',
            'refreshed_at' => 'datetime',
        ];
    }
}
