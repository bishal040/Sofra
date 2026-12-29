<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use App\Enums\VerificationCodeType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Food claim by a recipient or NGO (F-07, F-08).
 */
class Claim extends Model
{
    use HasFactory;

    protected $fillable = [
        'food_listing_id',
        'user_id',
        'quantity_claimed',
        'claimed_at',
        'estimated_arrival',
        'pickup_deadline',
        'status',
        'status_before_dispute',
        'confirmed_at',
        'recipient_confirmed_at',
        'fulfilled_at',
        'concluded_at',
        'delivery_requested',
        'claim_ip',
        'device_fingerprint',
    ];

    protected function casts(): array
    {
        return [
            'quantity_claimed' => 'float',
            'claimed_at' => 'datetime',
            'estimated_arrival' => 'datetime',
            'pickup_deadline' => 'datetime',
            'status' => ClaimStatus::class,
            'confirmed_at' => 'datetime',
            'recipient_confirmed_at' => 'datetime',
            'fulfilled_at' => 'datetime',
            'concluded_at' => 'datetime',
            'delivery_requested' => 'boolean',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(FoodListing::class, 'food_listing_id');
    }

    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verificationCode(): MorphOne
    {
        return $this->morphOne(VerificationCode::class, 'verifiable')
            ->where('type', VerificationCodeType::Pickup->value);
    }

    public function deliveryAssignment(): HasOne
    {
        return $this->hasOne(DeliveryAssignment::class)->latestOfMany();
    }

    public function deliveryAssignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class);
    }

    public function chatThread(): HasOne
    {
        return $this->hasOne(ChatThread::class);
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function noShowRecord(): HasOne
    {
        return $this->hasOne(NoShowRecord::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ClaimStatus::activeValues());
    }

    public function isActive(): bool
    {
        return $this->status?->isActive() ?? false;
    }
}
