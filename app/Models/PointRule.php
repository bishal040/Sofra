<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Admin-editable point rule (F-10).
 */
class PointRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'action_key',
        'name',
        'points',
        'daily_limit',
        'validation_description',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'daily_limit' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }
}
