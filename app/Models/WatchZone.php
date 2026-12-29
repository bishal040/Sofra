<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A saved proximity-alert zone (F-06): max 3 per user, radius 0.5-10 km.
 */
class WatchZone extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'label',
        'center_lat',
        'center_lng',
        'radius_km',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'center_lat' => 'float',
            'center_lng' => 'float',
            'radius_km' => 'float',
            'active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
