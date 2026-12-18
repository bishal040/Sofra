<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Food category with its maximum safe holding time (F-01) and risk flag (F-16).
 */
class FoodCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'max_safe_hours',
        'is_high_risk',
    ];

    protected function casts(): array
    {
        return [
            'max_safe_hours' => 'float',
            'is_high_risk' => 'boolean',
        ];
    }

    public function listings(): HasMany
    {
        return $this->hasMany(FoodListing::class);
    }

    public function safetyRules(): HasMany
    {
        return $this->hasMany(FoodSafetyRule::class);
    }
}
