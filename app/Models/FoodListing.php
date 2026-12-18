<?php

namespace App\Models;

use App\Enums\ListingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Surplus food listing (F-01, F-02, F-04, F-05).
 * Household listings store an offset approximate_lat/lng for public map/search (NFR-10).
 */
class FoodListing extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'food_category_id',
        'location_id',
        'schedule_occurrence_id',
        'title',
        'description',
        'quantity',
        'available_quantity',
        'fulfilled_quantity',
        'unit',
        'is_cooked',
        'prepared_at',
        'safe_until',
        'printed_expiry',
        'photo_path',
        'status',
        'delivery_welcome',
        'disclaimer_accepted',
        'ingredients',
        'preparation_conditions',
        'pickup_window_minutes',
        'partial_claims_allowed',
        'caution',
        'under_review',
        'address',
        'lat',
        'lng',
        'approximate_lat',
        'approximate_lng',
        'published_at',
        'alerts_dispatched_at',
        'expired_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'available_quantity' => 'float',
            'fulfilled_quantity' => 'float',
            'is_cooked' => 'boolean',
            'prepared_at' => 'datetime',
            'safe_until' => 'datetime',
            'printed_expiry' => 'date',
            'status' => ListingStatus::class,
            'delivery_welcome' => 'boolean',
            'disclaimer_accepted' => 'boolean',
            'pickup_window_minutes' => 'integer',
            'partial_claims_allowed' => 'boolean',
            'caution' => 'boolean',
            'under_review' => 'boolean',
            'lat' => 'float',
            'lng' => 'float',
            'approximate_lat' => 'float',
            'approximate_lng' => 'float',
            'published_at' => 'datetime',
            'alerts_dispatched_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FoodCategory::class, 'food_category_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function scheduleOccurrence(): BelongsTo
    {
        return $this->belongsTo(ScheduleOccurrence::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    public function allergenTags(): BelongsToMany
    {
        return $this->belongsToMany(AllergenTag::class);
    }

    public function dietaryTags(): BelongsToMany
    {
        return $this->belongsToMany(DietaryTag::class);
    }

    public function moderationFlags(): HasMany
    {
        return $this->hasMany(ModerationFlag::class);
    }

    public function incidentReports(): HasMany
    {
        return $this->hasMany(IncidentReport::class);
    }

    public function archiveLogs(): HasMany
    {
        return $this->hasMany(ArchiveLog::class);
    }

    public function scopePubliclyDiscoverable(Builder $query): Builder
    {
        return $query->where('status', ListingStatus::Active->value)
            ->where('under_review', false)
            ->where('available_quantity', '>', 0)
            ->where('safe_until', '>', now());
    }

    public function isAvailable(): bool
    {
        return $this->status === ListingStatus::Active
            && ! $this->under_review
            && $this->available_quantity > 0
            && $this->safe_until->isFuture();
    }

    public function remainingMinutes(): int
    {
        return (int) max(0, now()->diffInMinutes($this->safe_until, false));
    }

    /**
     * Publicly safe coordinates: household listings ALWAYS return approximate_lat/lng (NFR-10, F-05).
     *
     * @return array{lat: float, lng: float, is_approximate: bool}
     */
    public function publicCoordinates(): array
    {
        $isHousehold = $this->donor?->isHouseholdDonor() ?? true;

        return [
            'lat' => $isHousehold ? (float) $this->approximate_lat : (float) $this->lat,
            'lng' => $isHousehold ? (float) $this->approximate_lng : (float) $this->lng,
            'is_approximate' => $isHousehold,
        ];
    }
}
