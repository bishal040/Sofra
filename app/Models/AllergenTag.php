<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * One of the nine FDA major allergens (F-22).
 */
class AllergenTag extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'fda_code',
    ];

    public function listings(): BelongsToMany
    {
        return $this->belongsToMany(FoodListing::class);
    }
}
