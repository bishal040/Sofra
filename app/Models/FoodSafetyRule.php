<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Risk rule by category and donor type (F-16). Active rules are authoritative.
 */
class FoodSafetyRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'food_category_id',
        'donor_type',
        'high_risk',
        'max_safe_hours',
        'required_disclosure',
        'description',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'high_risk' => 'boolean',
            'max_safe_hours' => 'float',
            'active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FoodCategory::class, 'food_category_id');
    }
}
