<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Dietary label such as halal or vegetarian (F-22).
 */
class DietaryTag extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
    ];

    public function listings(): BelongsToMany
    {
        return $this->belongsToMany(FoodListing::class);
    }
}
