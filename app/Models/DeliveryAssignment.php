<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Volunteer delivery for a claim (F-13).
 */
class DeliveryAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_id',
        'volunteer_id',
        'status',
        'accepted_at',
        'pickup_deadline',
        'picked_up_at',
        'delivered_at',
        'released_at',
        'estimated_pickup_km',
        'estimated_delivery_km',
        'dropoff_lat',
        'dropoff_lng',
        'dropoff_address',
    ];

    protected function casts(): array
    {
        return [
            'status' => DeliveryStatus::class,
            'accepted_at' => 'datetime',
            'pickup_deadline' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
            'released_at' => 'datetime',
            'estimated_pickup_km' => 'float',
            'estimated_delivery_km' => 'float',
            'dropoff_lat' => 'float',
            'dropoff_lng' => 'float',
        ];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    public function volunteer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'volunteer_id');
    }

    /** Code A: held by the volunteer, entered by the donor at pickup. */
    public function pickupCode(): MorphOne
    {
        return $this->morphOne(VerificationCode::class, 'verifiable');
    }
}
