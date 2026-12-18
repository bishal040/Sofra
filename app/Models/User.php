<?php

namespace App\Models;

use App\Enums\DonorType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Single user table covering all Sofra roles (SRS §2.3):
 * donor (restaurant|household), recipient, volunteer, ngo, admin.
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'display_name',
        'email',
        'password',
        'phone',
        'phone_verified',
        'role',
        'donor_type',
        'status',
        'suspension_reason',
        'suspended_until',
        'legal_disclaimer_accepted',
        'total_points',
        'level_id',
        'reputation_score',
        'claim_restricted_until',
        'last_ip',
        'device_fingerprint',
        'anonymous_leaderboard',
        'anonymous_alias',
        'business_verified',
        'food_license',
        'ngo_opt_in',
        'onboarding_accepted',
        'organization_name',
        'registration_number',
        'organization_verified',
        'super_admin',
        'last_action_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'phone_verified' => 'boolean',
            'role' => UserRole::class,
            'donor_type' => DonorType::class,
            'status' => UserStatus::class,
            'suspended_until' => 'datetime',
            'legal_disclaimer_accepted' => 'boolean',
            'total_points' => 'integer',
            'reputation_score' => 'float',
            'claim_restricted_until' => 'datetime',
            'anonymous_leaderboard' => 'boolean',
            'business_verified' => 'boolean',
            'ngo_opt_in' => 'boolean',
            'onboarding_accepted' => 'boolean',
            'organization_verified' => 'boolean',
            'super_admin' => 'boolean',
            'last_action_at' => 'datetime',
        ];
    }

    public function isRole(UserRole|string $role): bool
    {
        $val = $role instanceof UserRole ? $role->value : $role;

        return $this->role?->value === $val;
    }

    public function isDonor(): bool
    {
        return $this->role === UserRole::Donor;
    }

    public function isHouseholdDonor(): bool
    {
        return $this->role === UserRole::Donor && $this->donor_type === DonorType::Household;
    }

    public function isRestaurantDonor(): bool
    {
        return $this->role === UserRole::Donor && $this->donor_type === DonorType::Restaurant;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isSuspended(): bool
    {
        if ($this->status === UserStatus::Banned) {
            return true;
        }
        if ($this->status === UserStatus::Suspended) {
            if ($this->suspended_until === null || $this->suspended_until->isFuture()) {
                return true;
            }
        }

        return false;
    }

    public function isClaimRestricted(): bool
    {
        return $this->claim_restricted_until !== null && $this->claim_restricted_until->isFuture();
    }

    public function publicName(): string
    {
        if ($this->anonymous_leaderboard) {
            return $this->anonymous_alias ?: ('Sofra Member #'.$this->id);
        }

        return $this->display_name ?: $this->name;
    }

    // Relationships

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(FoodListing::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    public function watchZones(): HasMany
    {
        return $this->hasMany(WatchZone::class);
    }

    public function dietaryProfile(): HasOne
    {
        return $this->hasOne(DietaryProfile::class);
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    public function badgeAwards(): HasMany
    {
        return $this->hasMany(BadgeAward::class);
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'badge_awards')->withPivot('awarded_at');
    }

    public function ratingsGiven(): HasMany
    {
        return $this->hasMany(Rating::class, 'rater_id');
    }

    public function ratingsReceived(): HasMany
    {
        return $this->hasMany(Rating::class, 'rated_id');
    }

    public function reputationRecord(): HasOne
    {
        return $this->hasOne(ReputationScore::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    public function deliveryAssignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class, 'volunteer_id');
    }

    public function donationSchedules(): HasMany
    {
        return $this->hasMany(DonationSchedule::class);
    }

    public function scheduleTemplates(): HasMany
    {
        return $this->hasMany(ScheduleTemplate::class);
    }

    public function collectionSchedules(): HasMany
    {
        return $this->hasMany(CollectionSchedule::class, 'ngo_user_id');
    }

    public function noShows(): HasMany
    {
        return $this->hasMany(NoShowRecord::class);
    }

    public function strikes(): HasMany
    {
        return $this->hasMany(Strike::class);
    }

    public function impactMetric(): HasOne
    {
        return $this->hasOne(ImpactMetric::class);
    }
}
