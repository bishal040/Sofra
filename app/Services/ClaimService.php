<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\CollectionOccurrenceStatus;
use App\Enums\CollectionScheduleStatus;
use App\Enums\CollectionStopStatus;
use App\Enums\DeliveryStatus;
use App\Enums\ListingStatus;
use App\Enums\UserRole;
use App\Enums\VerificationCodeType;
use App\Models\ChatThread;
use App\Models\Claim;
use App\Models\CollectionOccurrence;
use App\Models\CollectionSchedule;
use App\Models\CollectionStop;
use App\Models\DeliveryAssignment;
use App\Models\FoodListing;
use App\Models\NoShowRecord;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Claiming workflow with anti-hoarding (F-07), pickup verification & handoff (F-08),
 * and volunteer delivery assignment with two-code verification (F-13).
 * All critical writes use DB::transaction + lockForUpdate (NFR-15).
 */
class ClaimService
{
    public const MAX_VERIFICATION_ATTEMPTS = 5; // F-08

    public const MAX_VOLUNTEER_ASSIGNMENTS = 2; // F-13

    public const VOLUNTEER_PICKUP_TIMEOUT_MINUTES = 60; // F-13: 1 h

    public const UNVERIFIED_TIMEOUT_HOURS = 48; // F-08: 48 h

    public function __construct(
        private readonly PointEngine $points,
        private readonly NotificationEngine $notifications,
        private readonly GeoService $geo,
        private readonly AuditService $audit,
    ) {}

    /**
     * F-07: Create a claim with anti-hoarding limits, concurrency locking, 6-digit code, and chat thread.
     */
    public function createClaim(
        User $claimant,
        FoodListing $listing,
        float $quantityClaimed,
        bool $deliveryRequested = false,
        ?string $dropoffAddress = null,
        ?float $dropoffLat = null,
        ?float $dropoffLng = null,
        ?string $ip = null,
    ): Claim {
        if ($claimant->isClaimRestricted()) {
            throw ValidationException::withMessages([
                'claim' => 'Your claiming privileges are temporarily restricted until '.$claimant->claim_restricted_until->format('M d, Y H:i').' due to repeated no-shows.',
            ]);
        }

        if ($listing->user_id === $claimant->id) {
            throw ValidationException::withMessages([
                'claim' => 'You cannot claim your own food listing.',
            ]);
        }

        return DB::transaction(function () use ($claimant, $listing, $quantityClaimed, $deliveryRequested, $dropoffAddress, $dropoffLat, $dropoffLng, $ip) {
            // NFR-15: lock listing row so concurrent requests cannot over-claim
            $lockedListing = FoodListing::query()->lockForUpdate()->with('donor')->findOrFail($listing->id);

            if ($lockedListing->status !== ListingStatus::Active || $lockedListing->under_review || $lockedListing->safe_until->isPast()) {
                throw ValidationException::withMessages([
                    'claim' => 'This listing is no longer available for claiming.',
                ]);
            }

            // F-07: Max 3 active claims per user
            $maxActive = (int) SystemSetting::getValue('claims.max_active_per_user', 3);
            $activeCount = Claim::query()
                ->where('user_id', $claimant->id)
                ->whereIn('status', ClaimStatus::activeValues())
                ->lockForUpdate()
                ->count();

            if ($activeCount >= $maxActive) {
                throw ValidationException::withMessages([
                    'claim' => "You have reached the maximum of {$maxActive} active claims.",
                ]);
            }

            if ($quantityClaimed <= 0 || $quantityClaimed > (float) $lockedListing->available_quantity) {
                throw ValidationException::withMessages([
                    'quantity_claimed' => "Requested quantity must be between 0.1 and {$lockedListing->available_quantity}.",
                ]);
            }

            if (! $lockedListing->partial_claims_allowed && $quantityClaimed < (float) $lockedListing->available_quantity) {
                throw ValidationException::withMessages([
                    'quantity_claimed' => 'This donor requires claiming the full remaining quantity.',
                ]);
            }

            if ($deliveryRequested && ! $lockedListing->delivery_welcome) {
                throw ValidationException::withMessages([
                    'delivery_requested' => 'Volunteer delivery is not enabled for this listing.',
                ]);
            }

            $pickupMinutes = (int) ($lockedListing->pickup_window_minutes ?: SystemSetting::getValue('claims.default_pickup_minutes', 120));
            $deadline = now()->addMinutes($pickupMinutes);
            if ($deadline->gt($lockedListing->safe_until)) {
                $deadline = $lockedListing->safe_until->copy();
            }

            $claim = Claim::create([
                'food_listing_id' => $lockedListing->id,
                'user_id' => $claimant->id,
                'quantity_claimed' => $quantityClaimed,
                'claimed_at' => now(),
                'pickup_deadline' => $deadline,
                'status' => $deliveryRequested ? ClaimStatus::Pending : ClaimStatus::Confirmed,
                'confirmed_at' => $deliveryRequested ? null : now(),
                'delivery_requested' => $deliveryRequested,
                'claim_ip' => $ip ?? request()?->ip(),
            ]);

            // Decrement available quantity atomically
            $remaining = round((float) $lockedListing->available_quantity - $quantityClaimed, 2);
            $lockedListing->forceFill([
                'available_quantity' => max(0.0, $remaining),
                'status' => $remaining <= 0 ? ListingStatus::Claimed : ListingStatus::Active,
            ])->save();

            // F-07 / F-08: Generate 6-digit verification code (also Code B if volunteer delivery)
            $code = VerificationCode::create([
                'verifiable_type' => $claim->getMorphClass(),
                'verifiable_id' => $claim->id,
                'code' => $this->generateSixDigitCode(),
                'type' => VerificationCodeType::Pickup,
                'used' => false,
                'attempts' => 0,
                'locked' => false,
            ]);

            // F-19: Auto-create claim-scoped chat thread
            ChatThread::create([
                'claim_id' => $claim->id,
                'read_only' => false,
                'retention_days' => 90,
            ]);

            // F-13: Create pending volunteer delivery assignment if requested
            if ($deliveryRequested) {
                $estKm = ($dropoffLat !== null && $dropoffLng !== null)
                    ? round($this->geo->haversineKm($lockedListing->lat, $lockedListing->lng, $dropoffLat, $dropoffLng), 2)
                    : null;

                DeliveryAssignment::create([
                    'claim_id' => $claim->id,
                    'status' => DeliveryStatus::Pending,
                    'dropoff_address' => $dropoffAddress,
                    'dropoff_lat' => $dropoffLat,
                    'dropoff_lng' => $dropoffLng,
                    'estimated_delivery_km' => $estKm,
                ]);
            }

            // Notifications (F-18)
            if ($lockedListing->donor) {
                $this->notifications->send($lockedListing->donor, 'claim.created', [
                    'claimant' => $claimant->publicName(),
                    'quantity' => $quantityClaimed,
                    'unit' => $lockedListing->unit,
                    'title' => $lockedListing->title,
                ], route('claims.show', $claim));
            }

            $this->notifications->send($claimant, 'claim.confirmed', [
                'title' => $lockedListing->title,
                'code' => $code->code,
                'deadline' => $deadline->format('H:i'),
            ], route('claims.show', $claim));

            return $claim->fresh(['listing', 'verificationCode', 'deliveryAssignment', 'chatThread']);
        });
    }

    /**
     * F-08: Optional first-party receipt acknowledgement by the claimant ("I collected it").
     */
    public function confirmRecipientReceipt(Claim $claim, User $claimant): Claim
    {
        if ($claim->user_id !== $claimant->id) {
            abort(403);
        }

        if (! $claim->isActive()) {
            throw ValidationException::withMessages(['claim' => 'Only active claims can be acknowledged.']);
        }

        $claim->forceFill(['recipient_confirmed_at' => now()])->save();

        if ($code = $claim->verificationCode) {
            $code->forceFill([
                'first_confirmed_at' => $code->first_confirmed_at ?? now(),
                'first_confirmer_id' => $code->first_confirmer_id ?? $claimant->id,
            ])->save();
        }

        return $claim->fresh();
    }

    /**
     * F-13: Volunteer marks an accepted assignment as `en_route` on their way to the donor.
     */
    public function markDeliveryEnRoute(DeliveryAssignment $assignment, User $volunteer): DeliveryAssignment
    {
        if ($assignment->volunteer_id !== $volunteer->id) {
            abort(403);
        }

        if ($assignment->status !== DeliveryStatus::Accepted) {
            throw ValidationException::withMessages(['delivery' => 'Only accepted assignments can be marked en route.']);
        }

        $assignment->forceFill(['status' => DeliveryStatus::EnRoute])->save();

        return $assignment->fresh();
    }

    /**
     * F-14: Donor toggles opt-in eligibility for NGO recurring bulk collection routes.
     */
    public function updateDonorNgoOptIn(User $donor, bool $optIn): User
    {
        $donor->forceFill(['ngo_opt_in' => $optIn])->save();

        return $donor->fresh();
    }

    /**
     * F-14: NGO creates a recurring bulk collection route with opted-in donors, sorted by nearest-neighbour.
     *
     * @param  array<string, mixed>  $data
     */
    public function createCollectionSchedule(User $ngo, array $data): CollectionSchedule
    {
        return DB::transaction(function () use ($ngo, $data) {
            $schedule = CollectionSchedule::create([
                'ngo_user_id' => $ngo->id,
                'name' => trim((string) $data['name']),
                'collection_day' => (int) $data['collection_day'],
                'collection_time' => $data['collection_time'],
                'capacity' => (float) $data['capacity'],
                'status' => CollectionScheduleStatus::Active,
                'start_lat' => (float) $data['start_lat'],
                'start_lng' => (float) $data['start_lng'],
            ]);

            $donors = User::query()
                ->whereIn('id', $data['donor_ids'])
                ->where('role', UserRole::Donor->value)
                ->where('ngo_opt_in', true)
                ->with('locations')
                ->get();

            if ($donors->isEmpty()) {
                throw ValidationException::withMessages([
                    'donor_ids' => 'Please select at least one NGO-opted-in donor.',
                ]);
            }

            $schedule->donors()->sync($donors->pluck('id')->all());

            $scheduledAt = now()->next((int) $data['collection_day'])->setTimeFromTimeString($data['collection_time']);
            $this->generateOccurrenceForCollectionSchedule($schedule, $donors, $scheduledAt);

            return $schedule->fresh(['donors', 'occurrences.stops']);
        });
    }

    /**
     * Generate a CollectionOccurrence and nearest-neighbour sorted CollectionStops with unique 6-digit codes (F-14).
     *
     * @param  Collection<int, User>  $donors
     */
    public function generateOccurrenceForCollectionSchedule(
        CollectionSchedule $schedule,
        Collection $donors,
        Carbon $scheduledAt,
    ): CollectionOccurrence {
        $occurrence = CollectionOccurrence::firstOrCreate(
            ['collection_schedule_id' => $schedule->id, 'scheduled_at' => $scheduledAt],
            [
                'confirmation_deadline' => $scheduledAt->copy()->subHours(2),
                'status' => CollectionOccurrenceStatus::Scheduled,
            ],
        );

        if ($occurrence->stops()->exists()) {
            return $occurrence;
        }

        $rawStops = $donors->map(function (User $donor) use ($schedule) {
            $loc = $donor->locations->first();

            return [
                'id' => $donor->id,
                'lat' => (float) ($loc?->latitude ?? ($schedule->start_lat + 0.005)),
                'lng' => (float) ($loc?->longitude ?? ($schedule->start_lng + 0.005)),
                'address' => $loc?->address ?? ($donor->name.', Dhaka'),
            ];
        })->all();

        $ordered = $this->geo->orderNearestNeighbor((float) $schedule->start_lat, (float) $schedule->start_lng, $rawStops);

        foreach ($ordered as $idx => $s) {
            $stop = CollectionStop::create([
                'collection_occurrence_id' => $occurrence->id,
                'donor_id' => $s['id'],
                'route_order' => $idx + 1,
                'status' => CollectionStopStatus::AwaitingConfirmation,
                'lat' => $s['lat'],
                'lng' => $s['lng'],
                'address' => $s['address'],
            ]);

            VerificationCode::create([
                'verifiable_type' => $stop->getMorphClass(),
                'verifiable_id' => $stop->id,
                'code' => $this->generateSixDigitCode(),
                'type' => VerificationCodeType::Collection,
                'used' => false,
                'attempts' => 0,
                'locked' => false,
            ]);
        }

        return $occurrence;
    }

    /**
     * F-14: Donor confirms or declines an NGO bulk collection stop.
     * Declined stops are excluded and remaining active stops are re-ordered by nearest-neighbour.
     */
    public function respondToCollectionStop(
        CollectionStop $stop,
        User $donor,
        string $action,
        ?float $confirmedQuantity = null,
    ): CollectionStop {
        if ($stop->donor_id !== $donor->id) {
            abort(403);
        }

        DB::transaction(function () use ($stop, $action, $confirmedQuantity) {
            if ($action === 'decline') {
                $stop->forceFill([
                    'status' => CollectionStopStatus::Declined,
                    'route_order' => 0,
                ])->save();

                // Re-order remaining non-declined stops geographically (F-14)
                $occ = $stop->occurrence()->with('schedule', 'stops')->first();
                if ($occ && $occ->schedule) {
                    $activeStops = $occ->stops
                        ->where('status', '!=', CollectionStopStatus::Declined)
                        ->values();

                    $ordered = $this->geo->orderNearestNeighbor(
                        (float) $occ->schedule->start_lat,
                        (float) $occ->schedule->start_lng,
                        $activeStops->map(fn ($s) => ['id' => $s->id, 'lat' => (float) $s->lat, 'lng' => (float) $s->lng])->all(),
                    );

                    foreach ($ordered as $idx => $item) {
                        CollectionStop::query()->where('id', $item['id'])->update(['route_order' => $idx + 1]);
                    }
                }
            } else {
                $stop->forceFill([
                    'status' => CollectionStopStatus::Confirmed,
                    'confirmed_quantity' => $confirmedQuantity,
                ])->save();
            }
        });

        return $stop->fresh();
    }

    /**
     * F-14: NGO verifies a collection stop's 6-digit code (enforces 5-attempt lock + partial completion).
     */
    public function verifyCollectionStop(
        CollectionStop $stop,
        User $ngo,
        string $submittedCode,
        ?float $collectedQuantity = null,
    ): CollectionStop {
        $stop->loadMissing(['occurrence.schedule', 'verificationCode']);

        if ($stop->occurrence->schedule->ngo_user_id !== $ngo->id) {
            abort(403);
        }

        if ($stop->status === CollectionStopStatus::Declined) {
            throw ValidationException::withMessages(['code' => 'Declined stops are excluded from collection.']);
        }

        $code = $stop->verificationCode;
        if (! $code) {
            throw ValidationException::withMessages(['code' => 'No verification code found for this stop.']);
        }

        $this->assertAndCheckCode($code, $submittedCode, $stop->id);

        $qty = $collectedQuantity ?? (float) ($stop->confirmed_quantity ?? 1);

        return DB::transaction(function () use ($stop, $code, $qty, $ngo) {
            $code->forceFill([
                'used' => true,
                'first_confirmed_at' => now(),
                'first_confirmer_id' => $ngo->id,
                'second_confirmed_at' => now(),
                'second_confirmer_id' => $stop->donor_id,
            ])->save();

            $stop->forceFill([
                'status' => CollectionStopStatus::Collected,
                'collected_quantity' => $qty,
                'check_in_at' => now(),
            ])->save();

            $occ = $stop->occurrence;
            $eligibleStops = $occ->stops()
                ->where('status', '!=', CollectionStopStatus::Declined->value)
                ->get();

            $allCollected = $eligibleStops->isNotEmpty()
                && $eligibleStops->every(fn (CollectionStop $s) => $s->status === CollectionStopStatus::Collected);

            $occ->forceFill([
                'status' => $allCollected
                    ? CollectionOccurrenceStatus::Completed
                    : CollectionOccurrenceStatus::PartiallyCompleted,
            ])->save();

            return $stop->fresh();
        });
    }

    /**
     * F-07: Claimant cancels their active claim and restores listing availability.
     */
    public function cancelClaim(Claim $claim, User $actor): Claim
    {
        if ($claim->user_id !== $actor->id && ! $actor->isAdmin()) {
            abort(403);
        }

        if (! $claim->isActive()) {
            throw ValidationException::withMessages(['claim' => 'Only active claims can be cancelled.']);
        }

        return DB::transaction(function () use ($claim) {
            $lockedClaim = Claim::query()->lockForUpdate()->findOrFail($claim->id);
            $lockedListing = FoodListing::query()->lockForUpdate()->findOrFail($lockedClaim->food_listing_id);

            $lockedClaim->forceFill([
                'status' => ClaimStatus::Cancelled,
                'concluded_at' => now(),
            ])->save();

            $this->restoreListingQuantity($lockedListing, (float) $lockedClaim->quantity_claimed);
            $lockedClaim->chatThread()?->update(['read_only' => true, 'closed_at' => now()]);

            $lockedClaim->deliveryAssignments()
                ->whereIn('status', [DeliveryStatus::Pending->value, DeliveryStatus::Accepted->value])
                ->update(['status' => DeliveryStatus::Released->value, 'released_at' => now()]);

            return $lockedClaim->fresh();
        });
    }

    /**
     * F-08: Donor verifies the recipient's 6-digit pickup code (direct handoff).
     * Valid => claim fulfilled, listing fulfilled when all quantity fulfilled, points triggered.
     * Max 5 attempts => locked + admin notified.
     */
    public function verifyDirectPickupCode(Claim $claim, User $donor, string $submittedCode): Claim
    {
        $claim->loadMissing(['listing', 'verificationCode', 'claimant']);

        if ($claim->listing->user_id !== $donor->id) {
            abort(403, 'Only the listing donor can confirm pickup.');
        }

        if (! $claim->isActive()) {
            throw ValidationException::withMessages(['code' => 'This claim is not active.']);
        }

        $code = $claim->verificationCode;
        if (! $code) {
            throw ValidationException::withMessages(['code' => 'No verification code found for this claim.']);
        }

        $this->assertAndCheckCode($code, $submittedCode, $claim->id);

        return DB::transaction(function () use ($claim, $code, $donor) {
            $lockedClaim = Claim::query()->lockForUpdate()->with(['listing', 'claimant'])->findOrFail($claim->id);
            $lockedListing = FoodListing::query()->lockForUpdate()->findOrFail($lockedClaim->food_listing_id);

            $code->forceFill([
                'used' => true,
                'first_confirmed_at' => $code->first_confirmed_at ?? now(),
                'first_confirmer_id' => $code->first_confirmer_id ?? $donor->id,
                'second_confirmed_at' => now(),
                'second_confirmer_id' => $lockedClaim->user_id,
            ])->save();

            $lockedClaim->forceFill([
                'status' => ClaimStatus::Fulfilled,
                'fulfilled_at' => now(),
                'concluded_at' => now(),
            ])->save();

            $this->markListingFulfilledQuantity($lockedListing, (float) $lockedClaim->quantity_claimed);
            $lockedClaim->chatThread()?->update(['read_only' => true, 'closed_at' => now()]);

            // F-10: Trigger donor points
            $this->points->awardForFulfilledClaim($lockedClaim);

            // F-18: Prompt both parties to rate within 72 h
            if ($lockedClaim->claimant) {
                $this->notifications->send($lockedClaim->claimant, 'handoff.verified', [
                    'title' => $lockedListing->title,
                ], route('claims.show', $lockedClaim));
            }
            if ($lockedListing->donor) {
                $this->notifications->send($lockedListing->donor, 'handoff.verified', [
                    'title' => $lockedListing->title,
                ], route('claims.show', $lockedClaim));
            }

            return $lockedClaim->fresh(['listing', 'verificationCode']);
        });
    }

    /**
     * F-13: Volunteer accepts a pending delivery assignment (max 2 simultaneous).
     * Generates Code A (donor -> volunteer pickup); Code B is the claim's existing code.
     */
    public function acceptDeliveryAssignment(DeliveryAssignment $assignment, User $volunteer): DeliveryAssignment
    {
        return DB::transaction(function () use ($assignment, $volunteer) {
            $locked = DeliveryAssignment::query()->lockForUpdate()->with('claim.listing')->findOrFail($assignment->id);

            if ($locked->status !== DeliveryStatus::Pending) {
                throw ValidationException::withMessages(['delivery' => 'This delivery assignment is no longer available.']);
            }

            if ($locked->claim->user_id === $volunteer->id || $locked->claim->listing->user_id === $volunteer->id) {
                throw ValidationException::withMessages(['delivery' => 'You cannot volunteer to deliver your own claim or listing.']);
            }

            // F-13: Max 2 simultaneous active assignments per volunteer
            $activeAssignments = DeliveryAssignment::query()
                ->where('volunteer_id', $volunteer->id)
                ->whereIn('status', [
                    DeliveryStatus::Accepted->value,
                    DeliveryStatus::EnRoute->value,
                    DeliveryStatus::PickedUp->value,
                ])
                ->lockForUpdate()
                ->count();

            if ($activeAssignments >= self::MAX_VOLUNTEER_ASSIGNMENTS) {
                throw ValidationException::withMessages([
                    'delivery' => 'You may hold at most '.self::MAX_VOLUNTEER_ASSIGNMENTS.' active delivery assignments.',
                ]);
            }

            $locked->forceFill([
                'volunteer_id' => $volunteer->id,
                'status' => DeliveryStatus::Accepted,
                'accepted_at' => now(),
                'pickup_deadline' => now()->addMinutes(self::VOLUNTEER_PICKUP_TIMEOUT_MINUTES), // F-13: 1 h timeout
            ])->save();

            // Confirm the parent claim now that a volunteer is assigned
            $locked->claim->forceFill([
                'status' => ClaimStatus::Confirmed,
                'confirmed_at' => now(),
            ])->save();

            // Code A: donor -> volunteer pickup
            VerificationCode::updateOrCreate(
                [
                    'verifiable_type' => $locked->getMorphClass(),
                    'verifiable_id' => $locked->id,
                    'type' => VerificationCodeType::DeliveryPickup->value,
                ],
                [
                    'code' => $this->generateSixDigitCode(),
                    'used' => false,
                    'attempts' => 0,
                    'locked' => false,
                ],
            );

            $listing = $locked->claim->listing;
            if ($listing->donor) {
                $this->notifications->send($listing->donor, 'delivery.assigned', [
                    'volunteer' => $volunteer->publicName(),
                    'title' => $listing->title,
                ], route('claims.show', $locked->claim));
            }
            if ($locked->claim->claimant) {
                $this->notifications->send($locked->claim->claimant, 'delivery.assigned', [
                    'volunteer' => $volunteer->publicName(),
                    'title' => $listing->title,
                ], route('claims.show', $locked->claim));
            }

            return $locked->fresh(['pickupCode', 'claim.listing']);
        });
    }

    /**
     * F-13: Code A — donor enters volunteer's pickup code to confirm food handed to volunteer.
     */
    public function verifyVolunteerPickupCode(DeliveryAssignment $assignment, User $donor, string $submittedCode): DeliveryAssignment
    {
        $assignment->loadMissing(['claim.listing', 'pickupCode']);

        if ($assignment->claim->listing->user_id !== $donor->id) {
            abort(403, 'Only the donor can verify volunteer pickup.');
        }

        if (! in_array($assignment->status, [DeliveryStatus::Accepted, DeliveryStatus::EnRoute], true)) {
            throw ValidationException::withMessages(['code' => 'This delivery is not awaiting pickup.']);
        }

        $codeA = $assignment->pickupCode;
        if (! $codeA) {
            throw ValidationException::withMessages(['code' => 'Pickup code A not found.']);
        }

        $this->assertAndCheckCode($codeA, $submittedCode, $assignment->claim_id);

        return DB::transaction(function () use ($assignment, $codeA, $donor) {
            $codeA->forceFill([
                'used' => true,
                'first_confirmed_at' => now(),
                'first_confirmer_id' => $donor->id,
                'second_confirmed_at' => now(),
                'second_confirmer_id' => $assignment->volunteer_id,
            ])->save();

            $assignment->forceFill([
                'status' => DeliveryStatus::PickedUp,
                'picked_up_at' => now(),
            ])->save();

            return $assignment->fresh();
        });
    }

    /**
     * F-13: Code B — volunteer enters recipient's claim code upon drop-off.
     * Completes delivery, fulfills claim, awards points to donor AND volunteer.
     */
    public function verifyVolunteerDeliveryCode(DeliveryAssignment $assignment, User $volunteer, string $submittedCode): DeliveryAssignment
    {
        $assignment->loadMissing(['claim.listing.donor', 'claim.verificationCode', 'claim.claimant']);

        if ($assignment->volunteer_id !== $volunteer->id) {
            abort(403, 'Only the assigned volunteer can confirm drop-off.');
        }

        if ($assignment->status !== DeliveryStatus::PickedUp) {
            throw ValidationException::withMessages(['code' => 'Food must be picked up (Code A) before confirming drop-off (Code B).']);
        }

        $codeB = $assignment->claim->verificationCode;
        if (! $codeB) {
            throw ValidationException::withMessages(['code' => 'Recipient delivery code B not found.']);
        }

        $this->assertAndCheckCode($codeB, $submittedCode, $assignment->claim_id);

        return DB::transaction(function () use ($assignment, $codeB, $volunteer) {
            $claim = Claim::query()->lockForUpdate()->with(['listing.donor', 'claimant'])->findOrFail($assignment->claim_id);
            $listing = FoodListing::query()->lockForUpdate()->findOrFail($claim->food_listing_id);

            $codeB->forceFill([
                'used' => true,
                'first_confirmed_at' => now(),
                'first_confirmer_id' => $volunteer->id,
                'second_confirmed_at' => now(),
                'second_confirmer_id' => $claim->user_id,
            ])->save();

            $assignment->forceFill([
                'status' => DeliveryStatus::Delivered,
                'delivered_at' => now(),
            ])->save();

            $claim->forceFill([
                'status' => ClaimStatus::Fulfilled,
                'fulfilled_at' => now(),
                'concluded_at' => now(),
            ])->save();

            $this->markListingFulfilledQuantity($listing, (float) $claim->quantity_claimed);
            $claim->chatThread()?->update(['read_only' => true, 'closed_at' => now()]);

            // F-10 & F-13: Award points to both donor and volunteer
            $this->points->awardForFulfilledClaim($claim);
            $this->points->awardForVolunteerDelivery($volunteer, $claim);

            if ($claim->claimant) {
                $this->notifications->send($claim->claimant, 'handoff.verified', ['title' => $listing->title], route('claims.show', $claim));
            }
            if ($listing->donor) {
                $this->notifications->send($listing->donor, 'handoff.verified', ['title' => $listing->title], route('claims.show', $claim));
            }

            return $assignment->fresh(['claim.listing']);
        });
    }

    /**
     * F-07: Release claims whose pickup_deadline passed without handoff.
     * Records a NoShowRecord; 3 no-shows in 30 days => 7-day claim restriction.
     */
    public function releaseTimedOutClaims(): int
    {
        $overdue = Claim::query()
            ->with(['listing', 'claimant'])
            ->whereIn('status', ClaimStatus::activeValues())
            ->where('pickup_deadline', '<=', now())
            ->whereDoesntHave('deliveryAssignment', fn ($q) => $q->where('status', DeliveryStatus::PickedUp->value))
            ->get();

        $released = 0;
        $threshold = (int) SystemSetting::getValue('claims.noshow_threshold', 3);
        $restrictDays = (int) SystemSetting::getValue('claims.restriction_days', 7);

        foreach ($overdue as $claim) {
            DB::transaction(function () use ($claim, &$released, $threshold, $restrictDays) {
                $lockedClaim = Claim::query()->lockForUpdate()->find($claim->id);
                if (! $lockedClaim || ! $lockedClaim->isActive()) {
                    return;
                }

                $lockedListing = FoodListing::query()->lockForUpdate()->findOrFail($lockedClaim->food_listing_id);

                $lockedClaim->forceFill([
                    'status' => ClaimStatus::NoShow,
                    'concluded_at' => now(),
                ])->save();

                $this->restoreListingQuantity($lockedListing, (float) $lockedClaim->quantity_claimed);
                $lockedClaim->chatThread()?->update(['read_only' => true, 'closed_at' => now()]);

                // Record no-show for the claimant (only if not waiting on a volunteer pickup)
                if (! $lockedClaim->delivery_requested) {
                    NoShowRecord::firstOrCreate(
                        ['claim_id' => $lockedClaim->id],
                        ['user_id' => $lockedClaim->user_id, 'recorded_at' => now()],
                    );

                    // F-07: 3 no-shows in 30 days => 7-day claim restriction
                    $recentNoShows = NoShowRecord::query()
                        ->where('user_id', $lockedClaim->user_id)
                        ->where('recorded_at', '>=', now()->subDays(30))
                        ->count();

                    if ($recentNoShows >= $threshold) {
                        User::query()->where('id', $lockedClaim->user_id)->update([
                            'claim_restricted_until' => now()->addDays($restrictDays),
                        ]);
                    }
                }

                if ($claim->claimant) {
                    $this->notifications->send($claim->claimant, 'claim.released', [
                        'title' => $lockedListing->title,
                        'reason' => 'pickup deadline passed',
                    ]);
                }

                $released++;
            });
        }

        return $released;
    }

    /**
     * F-13: Release accepted volunteer deliveries not picked up within 1 h back to pending pool.
     */
    public function releaseStaleVolunteerPickups(): int
    {
        $stale = DeliveryAssignment::query()
            ->whereIn('status', [DeliveryStatus::Accepted->value, DeliveryStatus::EnRoute->value])
            ->whereNotNull('pickup_deadline')
            ->where('pickup_deadline', '<=', now())
            ->get();

        $count = 0;
        foreach ($stale as $assignment) {
            DB::transaction(function () use ($assignment, &$count) {
                $assignment->forceFill([
                    'status' => DeliveryStatus::Released,
                    'released_at' => now(),
                ])->save();

                // Re-open a fresh pending assignment for another volunteer
                DeliveryAssignment::create([
                    'claim_id' => $assignment->claim_id,
                    'status' => DeliveryStatus::Pending,
                    'dropoff_address' => $assignment->dropoff_address,
                    'dropoff_lat' => $assignment->dropoff_lat,
                    'dropoff_lng' => $assignment->dropoff_lng,
                    'estimated_delivery_km' => $assignment->estimated_delivery_km,
                ]);

                $assignment->claim()->update(['status' => ClaimStatus::Pending->value]);
                $count++;
            });
        }

        return $count;
    }

    /**
     * F-08: Mark claims with no confirmation after 48 h as `unverified` (no points awarded).
     */
    public function markUnverifiedHandoffs(): int
    {
        $cutoff = now()->subHours(self::UNVERIFIED_TIMEOUT_HOURS);

        $stale = Claim::query()
            ->whereIn('status', ClaimStatus::activeValues())
            ->where('claimed_at', '<=', $cutoff)
            ->get();

        $count = 0;
        foreach ($stale as $claim) {
            $claim->forceFill([
                'status' => ClaimStatus::Unverified,
                'concluded_at' => now(),
            ])->save();
            $claim->chatThread()?->update(['read_only' => true, 'closed_at' => now()]);
            $count++;
        }

        return $count;
    }

    /**
     * Validate submitted 6-digit code, incrementing attempts and locking at 5 failures (F-08).
     */
    private function assertAndCheckCode(VerificationCode $code, string $submittedCode, int $claimId): void
    {
        if ($code->used) {
            throw ValidationException::withMessages(['code' => 'This verification code has already been used.']);
        }

        if ($code->locked || $code->attempts >= self::MAX_VERIFICATION_ATTEMPTS) {
            throw ValidationException::withMessages(['code' => 'Verification code is locked after 5 failed attempts. An administrator has been notified.']);
        }

        if (! hash_equals($code->code, trim($submittedCode))) {
            $attempts = $code->attempts + 1;
            $locked = $attempts >= self::MAX_VERIFICATION_ATTEMPTS;

            $code->forceFill([
                'attempts' => $attempts,
                'locked' => $locked,
            ])->save();

            if ($locked) {
                $this->notifications->notifyAdmins('handoff.locked', ['claim_id' => $claimId], route('admin.console'));
                $this->audit->log(null, 'handoff.code_locked', $code, "Locked after {$attempts} failed attempts on claim #{$claimId}.");

                throw ValidationException::withMessages([
                    'code' => 'Maximum 5 attempts reached. Verification code is now locked and an admin has been notified.',
                ]);
            }

            $remaining = self::MAX_VERIFICATION_ATTEMPTS - $attempts;
            throw ValidationException::withMessages([
                'code' => "Invalid verification code. {$remaining} attempt(s) remaining.",
            ]);
        }
    }

    private function restoreListingQuantity(FoodListing $listing, float $quantity): void
    {
        if (in_array($listing->status, [ListingStatus::Expired, ListingStatus::Archived, ListingStatus::Removed], true)) {
            return;
        }

        $newAvailable = min((float) $listing->quantity, round((float) $listing->available_quantity + $quantity, 2));
        $listing->forceFill([
            'available_quantity' => $newAvailable,
            'status' => ($newAvailable > 0 && $listing->safe_until->isFuture()) ? ListingStatus::Active : $listing->status,
        ])->save();
    }

    private function markListingFulfilledQuantity(FoodListing $listing, float $quantity): void
    {
        $newFulfilled = round((float) $listing->fulfilled_quantity + $quantity, 2);
        $updates = ['fulfilled_quantity' => $newFulfilled];

        // Listing becomes fulfilled once all quantity is fulfilled (diagram constraint)
        if ($newFulfilled >= (float) $listing->quantity && (float) $listing->available_quantity <= 0) {
            $updates['status'] = ListingStatus::Fulfilled;
        }

        $listing->forceFill($updates)->save();
    }

    private function generateSixDigitCode(): string
    {
        // Diagram constraint: unique six-digit code among active unused codes
        do {
            $candidate = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (VerificationCode::query()->where('code', $candidate)->where('used', false)->exists());

        return $candidate;
    }
}
