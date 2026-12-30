<?php

namespace App\Models;

use App\Enums\OccurrenceStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One generated run of a recurring schedule awaiting donor response (F-03).
 */
class ScheduleOccurrence extends Model
{
    use HasFactory;

    protected $fillable = [
        'donation_schedule_id',
        'scheduled_at',
        'response_deadline',
        'status',
        'adjusted_quantity',
        'food_listing_id',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'response_deadline' => 'datetime',
            'status' => OccurrenceStatus::class,
            'adjusted_quantity' => 'float',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(DonationSchedule::class, 'donation_schedule_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(FoodListing::class, 'food_listing_id');
    }
}
