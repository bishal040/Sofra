<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Milestone badge definition (F-11).
 */
class Badge extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'criteria_type',
        'criteria_value',
        'category',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'criteria_value' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function awards(): HasMany
    {
        return $this->hasMany(BadgeAward::class);
    }
}
