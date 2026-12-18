<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\IncidentStatus;
use App\Enums\ListingStatus;
use App\Enums\UserStatus;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Models\FoodSafetyRule;
use App\Models\IncidentReport;
use App\Models\Strike;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Food safety validation (F-01) and incident compliance enforcement (F-16).
 */
class FoodSafetyService
{
    public const INCIDENT_SUSPEND_THRESHOLD = 2; // F-16: 2 confirmed incidents in 90 days

    public const INCIDENT_WINDOW_DAYS = 90;

    public function __construct(
        private readonly NotificationEngine $notifications,
        private readonly AuditService $audit,
    ) {}

    /**
     * Determine authoritative max safe hours for a category + donor type (F-01, F-16).
     */
    public function maxSafeHoursFor(FoodCategory $category, ?string $donorType = null, bool $isCooked = false): float
    {
        $rule = FoodSafetyRule::query()
            ->where('active', true)
            ->where('food_category_id', $category->id)
            ->where(function ($q) use ($donorType) {
                $q->whereNull('donor_type');
                if ($donorType) {
                    $q->orWhere('donor_type', $donorType);
                }
            })
            ->orderByRaw('donor_type IS NULL ASC') // donor-specific rule takes precedence
            ->first();

        $hours = $rule?->max_safe_hours ?? (float) $category->max_safe_hours;

        // F-01: cooked food is strictly <= 12 h
        if ($isCooked) {
            $hours = min($hours, 12.0);
        }

        return $hours;
    }

    /**
     * Validate listing safety metadata and required disclosures before publish (F-01, F-16).
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException
     */
    public function validateListingSafety(
        User $donor,
        FoodCategory $category,
        Carbon $preparedAt,
        Carbon $safeUntil,
        bool $isCooked,
        bool $disclaimerAccepted,
        array $attributes = [],
    ): bool {
        if ($safeUntil->lte(now())) {
            throw ValidationException::withMessages([
                'safe_until' => 'Safe-until time must be in the future.',
            ]);
        }

        if ($safeUntil->lte($preparedAt)) {
            throw ValidationException::withMessages([
                'safe_until' => 'Safe-until time must be after preparation time.',
            ]);
        }

        $maxHours = $this->maxSafeHoursFor($category, $donor->donor_type?->value, $isCooked);
        $maxSafeUntil = $preparedAt->copy()->addMinutes((int) round($maxHours * 60));

        // F-01: safe_until must be within max_safe_hours of prepared_at (cooked <= 12h)
        if ($safeUntil->gt($maxSafeUntil)) {
            throw ValidationException::withMessages([
                'safe_until' => "Safe-until time exceeds the maximum {$maxHours} hours from preparation time for this food type.",
            ]);
        }

        // F-01: household + cooked => safety disclaimer checkbox required
        if ($donor->isHouseholdDonor() && $isCooked && ! $disclaimerAccepted) {
            throw ValidationException::withMessages([
                'disclaimer_accepted' => 'Household donors must accept the cooked food safety disclaimer.',
            ]);
        }

        // F-16: Enforce active FoodSafetyRule required_disclosure (e.g. preparation_conditions or ingredients)
        $this->validateDisclosures($category, $donor->donor_type?->value, $disclaimerAccepted, $attributes);

        return $this->isHighRisk($category, $donor->donor_type?->value);
    }

    /**
     * F-16 (diagram: validateDisclosures): verify required disclosures configured on active FoodSafetyRules.
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException
     */
    public function validateDisclosures(
        FoodCategory $category,
        ?string $donorType,
        bool $disclaimerAccepted,
        array $attributes = [],
    ): bool {
        $rules = FoodSafetyRule::query()
            ->where('active', true)
            ->where('food_category_id', $category->id)
            ->whereNotNull('required_disclosure')
            ->where(function ($q) use ($donorType) {
                $q->whereNull('donor_type');
                if ($donorType) {
                    $q->orWhere('donor_type', $donorType);
                }
            })
            ->get();

        foreach ($rules as $rule) {
            $req = $rule->required_disclosure;
            if ($req === 'disclaimer' && ! $disclaimerAccepted) {
                throw ValidationException::withMessages([
                    'disclaimer_accepted' => $rule->description ?: 'Safety disclaimer is required for this food category.',
                ]);
            }
            if (in_array($req, ['preparation_conditions', 'ingredients'], true)) {
                $val = trim((string) ($attributes[$req] ?? ''));
                if ($val === '') {
                    $label = str_replace('_', ' ', $req);
                    throw ValidationException::withMessages([
                        $req => "High-risk safety rule requires disclosing {$label} for {$category->name}.",
                    ]);
                }
            }
        }

        return true;
    }

    /**
     * High-risk items (e.g. raw seafood, dairy) receive a caution badge (F-16).
     */
    public function isHighRisk(FoodCategory $category, ?string $donorType = null): bool
    {
        if ($category->is_high_risk) {
            return true;
        }

        return FoodSafetyRule::query()
            ->where('active', true)
            ->where('food_category_id', $category->id)
            ->where('high_risk', true)
            ->where(function ($q) use ($donorType) {
                $q->whereNull('donor_type');
                if ($donorType) {
                    $q->orWhere('donor_type', $donorType);
                }
            })
            ->exists();
    }

    /**
     * Submit a food-safety incident report to the admin priority queue (F-16).
     */
    public function submitIncident(
        FoodListing $listing,
        User $reporter,
        string $reasonCategory,
        string $description,
        ?int $claimId = null,
        ?string $photoPath = null,
    ): IncidentReport {
        $report = IncidentReport::create([
            'food_listing_id' => $listing->id,
            'claim_id' => $claimId,
            'reporter_id' => $reporter->id,
            'donor_id' => $listing->user_id,
            'reason_category' => $reasonCategory,
            'description' => $description,
            'photo_path' => $photoPath,
            'status' => IncidentStatus::Open,
        ]);

        $this->notifications->notifyAdmins('account.action', [
            'action' => 'Food Safety Incident Reported',
            'reason' => "Listing #{$listing->id} ({$reasonCategory})",
        ], route('admin.console'));

        return $report;
    }

    /**
     * Admin confirms or dismisses a food-safety incident (F-16).
     * 2 confirmed incidents in 90 days => auto-suspend donor + cancel all active listings.
     */
    public function reviewIncident(IncidentReport $report, User $admin, bool $confirm, ?string $notes = null): IncidentReport
    {
        return DB::transaction(function () use ($report, $admin, $confirm, $notes) {
            $report->forceFill([
                'status' => $confirm ? IncidentStatus::Confirmed : IncidentStatus::Dismissed,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ])->save();

            $this->audit->log(
                $admin,
                $confirm ? 'incident.confirmed' : 'incident.dismissed',
                $report,
                $notes,
                ['donor_id' => $report->donor_id, 'listing_id' => $report->food_listing_id],
            );

            if ($confirm) {
                $donor = User::query()->lockForUpdate()->findOrFail($report->donor_id);

                Strike::create([
                    'user_id' => $donor->id,
                    'reason' => "Confirmed food safety incident: {$report->reason_category}",
                    'source_type' => $report->getMorphClass(),
                    'source_id' => $report->id,
                    'issued_by' => $admin->id,
                    'issued_at' => now(),
                ]);

                $confirmedCount = IncidentReport::query()
                    ->where('donor_id', $donor->id)
                    ->where('status', IncidentStatus::Confirmed->value)
                    ->where('reviewed_at', '>=', now()->subDays(self::INCIDENT_WINDOW_DAYS))
                    ->count();

                // F-16: 2 confirmed incidents in 90 days => auto-suspend + cancel active listings
                if ($confirmedCount >= self::INCIDENT_SUSPEND_THRESHOLD) {
                    $this->suspendUnsafeDonor($donor, $admin);
                }
            }

            return $report->fresh();
        });
    }

    private function suspendUnsafeDonor(User $donor, User $admin): void
    {
        $donor->forceFill([
            'status' => UserStatus::Suspended,
            'suspension_reason' => 'Auto-suspended: 2 confirmed food safety incidents within 90 days (F-16).',
            'suspended_until' => now()->addDays(30),
        ])->save();

        // Cancel all active listings and release their active claims
        $activeListings = FoodListing::query()
            ->where('user_id', $donor->id)
            ->whereIn('status', [ListingStatus::Active->value, ListingStatus::Claimed->value])
            ->get();

        foreach ($activeListings as $listing) {
            $listing->forceFill([
                'status' => ListingStatus::Removed,
                'available_quantity' => 0,
            ])->save();

            $listing->claims()
                ->whereIn('status', ClaimStatus::activeValues())
                ->update([
                    'status' => ClaimStatus::Cancelled->value,
                    'concluded_at' => now(),
                ]);
        }

        $this->audit->recordAdminAction(
            $admin,
            $donor,
            'user.auto_suspended_safety',
            '2 confirmed food safety incidents in 90 days',
            "Cancelled {$activeListings->count()} active listing(s).",
        );

        $this->notifications->send($donor, 'account.action', [
            'action' => 'Account Suspended (Food Safety)',
            'reason' => '2 confirmed food safety incidents within 90 days. Active listings have been cancelled.',
        ]);
    }
}
