<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Food details reused by a recurring donation schedule (F-03).
 */
class ScheduleTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'food_category_id',
        'title',
        'description',
        'quantity',
        'unit',
        'is_cooked',
        'photo_path',
        'ingredients',
        'preparation_conditions',
        'disclaimer_accepted',
        'delivery_welcome',
        'address',
        'lat',
        'lng',
        'allergen_tag_ids',
        'dietary_tag_ids',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'is_cooked' => 'boolean',
            'disclaimer_accepted' => 'boolean',
            'delivery_welcome' => 'boolean',
            'lat' => 'float',
            'lng' => 'float',
            'allergen_tag_ids' => 'array',
            'dietary_tag_ids' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FoodCategory::class, 'food_category_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(DonationSchedule::class);
    }
}
