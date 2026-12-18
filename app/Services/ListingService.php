<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Enums\OccurrenceStatus;
use App\Enums\ScheduleStatus;
use App\Jobs\BatchProximityAlertsJob;
use App\Models\ArchiveLog;
use App\Models\DonationSchedule;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Models\ScheduleOccurrence;
use App\Models\ScheduleTemplate;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;

/**
 * Listing creation (F-01), lifecycle & expiry/archival (F-02), and recurring schedules (F-03).
 */
class ListingService
{
    public function __construct(
        private readonly FoodSafetyService $safety,
        private readonly GeoService $geo,
        private readonly ModerationEngine $moderation,
        private readonly NotificationEngine $notifications,
        private readonly AuditService $audit,
    ) {}

    /**
     * Create and publish a surplus food listing (F-01).
     *
     * @param  array<string, mixed>  $data
     */
    public function createListing(User $donor, array $data, ?UploadedFile $photo = null): FoodListing
    {
        $category = FoodCategory::query()->findOrFail($data['food_category_id']);
        $preparedAt = Carbon::parse($data['prepared_at']);
        $safeUntil = Carbon::parse($data['safe_until']);
        $isCooked = (bool) ($data['is_cooked'] ?? ($category->slug === 'cooked'));
        $disclaimerAccepted = (bool) ($data['disclaimer_accepted'] ?? false);

        // F-01 & F-16 safety validation (incl. required disclosures)
        $isHighRisk = $this->safety->validateListingSafety(
            $donor,
            $category,
            $preparedAt,
            $safeUntil,
            $isCooked,
            $disclaimerAccepted,
            $data,
        );

        // Resolve coordinates via pin or Nominatim geocoding
        $lat = isset($data['lat']) && $data['lat'] !== '' ? (float) $data['lat'] : null;
        $lng = isset($data['lng']) && $data['lng'] !== '' ? (float) $data['lng'] : null;

        if ($lat === null || $lng === null) {
            $geocoded = $this->geo->geocode((string) ($data['address'] ?? ''));
            if (! $geocoded) {
                throw ValidationException::withMessages([
                    'address' => 'Could not geocode this address. Please drop a pin on the map.',
                ]);
            }
            $lat = $geocoded['lat'];
            $lng = $geocoded['lng'];
        }

        // F-05 / NFR-10: household pins are offset ~200m (stable per listing); restaurants exact
        $approx = $donor->isHouseholdDonor()
            ? $this->geo->offsetCoordinates($lat, $lng)
            : ['lat' => $lat, 'lng' => $lng];

        $photoPath = $photo ? $this->storeOptimizedPhoto($photo) : ($data['photo_path'] ?? null);

        return DB::transaction(function () use ($donor, $category, $data, $preparedAt, $safeUntil, $isCooked, $disclaimerAccepted, $isHighRisk, $lat, $lng, $approx, $photoPath) {
            $quantity = (float) $data['quantity'];

            $listing = FoodListing::create([
                'user_id' => $donor->id,
                'food_category_id' => $category->id,
                'schedule_occurrence_id' => $data['schedule_occurrence_id'] ?? null,
                'title' => trim((string) $data['title']),
                'description' => $data['description'] ?? null,
                'quantity' => $quantity,
                'available_quantity' => $quantity,
                'fulfilled_quantity' => 0,
                'unit' => $data['unit'] ?? 'servings',
                'is_cooked' => $isCooked,
                'prepared_at' => $preparedAt,
                'safe_until' => $safeUntil,
                'printed_expiry' => $data['printed_expiry'] ?? null,
                'photo_path' => $photoPath,
                'status' => ListingStatus::Active,
                'delivery_welcome' => (bool) ($data['delivery_welcome'] ?? false),
                'disclaimer_accepted' => $disclaimerAccepted,
                'ingredients' => $data['ingredients'] ?? null,
                'preparation_conditions' => $data['preparation_conditions'] ?? null,
                'pickup_window_minutes' => (int) ($data['pickup_window_minutes'] ?? 120),
                'partial_claims_allowed' => (bool) ($data['partial_claims_allowed'] ?? true),
                'caution' => $isHighRisk,
                'under_review' => false,
                'address' => trim((string) $data['address']),
                'lat' => $lat,
                'lng' => $lng,
                'approximate_lat' => $approx['lat'],
                'approximate_lng' => $approx['lng'],
                'published_at' => now(),
            ]);

            if (! empty($data['allergen_tag_ids'])) {
                $listing->allergenTags()->sync($data['allergen_tag_ids']);
            }
            if (! empty($data['dietary_tag_ids'])) {
                $listing->dietaryTags()->sync($data['dietary_tag_ids']);
            }

            // F-17: run automated moderation rules immediately on creation
            $this->moderation->evaluateListing($listing);

            // F-01 / F-06: schedule 5-min batched proximity alert dispatch (idempotent with scheduler)
            BatchProximityAlertsJob::dispatch()->delay(now()->addMinutes(5));

            return $listing->fresh(['category', 'allergenTags', 'dietaryTags', 'moderationFlags']);
        });
    }

    /**
     * Update an active listing owned by the donor.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateListing(FoodListing $listing, array $data, ?UploadedFile $photo = null): FoodListing
    {
        if (! in_array($listing->status, [ListingStatus::Active, ListingStatus::Claimed], true)) {
            throw ValidationException::withMessages(['status' => 'Only active listings can be edited.']);
        }

        $listing->loadMissing('donor', 'category');
        $category = isset($data['food_category_id'])
            ? FoodCategory::query()->findOrFail($data['food_category_id'])
            : $listing->category;

        $preparedAt = isset($data['prepared_at']) ? Carbon::parse($data['prepared_at']) : $listing->prepared_at;
        $safeUntil = isset($data['safe_until']) ? Carbon::parse($data['safe_until']) : $listing->safe_until;
        $isCooked = array_key_exists('is_cooked', $data) ? (bool) $data['is_cooked'] : $listing->is_cooked;
        $disclaimer = array_key_exists('disclaimer_accepted', $data) ? (bool) $data['disclaimer_accepted'] : $listing->disclaimer_accepted;

        $isHighRisk = $this->safety->validateListingSafety($listing->donor, $category, $preparedAt, $safeUntil, $isCooked, $disclaimer);

        $reserved = max(0, (float) $listing->quantity - (float) $listing->available_quantity);
        $newQuantity = isset($data['quantity']) ? (float) $data['quantity'] : (float) $listing->quantity;
        if ($newQuantity < $reserved) {
            throw ValidationException::withMessages(['quantity' => "Quantity cannot be less than already claimed/fulfilled ({$reserved})."]);
        }

        $photoPath = $photo ? $this->storeOptimizedPhoto($photo) : $listing->photo_path;

        $listing->fill([
            'food_category_id' => $category->id,
            'title' => isset($data['title']) ? trim((string) $data['title']) : $listing->title,
            'description' => $data['description'] ?? $listing->description,
            'quantity' => $newQuantity,
            'available_quantity' => max(0, $newQuantity - $reserved),
            'unit' => $data['unit'] ?? $listing->unit,
            'is_cooked' => $isCooked,
            'prepared_at' => $preparedAt,
            'safe_until' => $safeUntil,
            'delivery_welcome' => array_key_exists('delivery_welcome', $data) ? (bool) $data['delivery_welcome'] : $listing->delivery_welcome,
            'pickup_window_minutes' => (int) ($data['pickup_window_minutes'] ?? $listing->pickup_window_minutes),
            'caution' => $isHighRisk,
            'photo_path' => $photoPath,
        ])->save();

        if (array_key_exists('allergen_tag_ids', $data)) {
            $listing->allergenTags()->sync($data['allergen_tag_ids'] ?? []);
        }
        if (array_key_exists('dietary_tag_ids', $data)) {
            $listing->dietaryTags()->sync($data['dietary_tag_ids'] ?? []);
        }

        return $listing->fresh();
    }

    public function removeListing(FoodListing $listing, User $actor): void
    {
        if ($listing->user_id !== $actor->id && ! $actor->isAdmin()) {
            abort(403);
        }

        DB::transaction(function () use ($listing) {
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
        });
    }

    public function toggleSchedule(DonationSchedule $schedule, User $donor): DonationSchedule
    {
        if ($schedule->user_id !== $donor->id) {
            abort(403);
        }

        $schedule->forceFill([
            'status' => $schedule->status === ScheduleStatus::Active ? ScheduleStatus::Paused : ScheduleStatus::Active,
        ])->save();

        return $schedule->fresh();
    }

    public function deleteSchedule(DonationSchedule $schedule, User $donor): void
    {
        if ($schedule->user_id !== $donor->id) {
            abort(403);
        }

        $schedule->forceFill(['status' => ScheduleStatus::Deleted])->save();
    }

    /**
     * F-02: Expire all overdue listings, release their active claims, and notify donors.
     */
    public function expireOverdueListings(): int
    {
        $overdue = FoodListing::query()
            ->with(['donor', 'claims' => fn ($q) => $q->whereIn('status', ClaimStatus::activeValues())])
            ->whereIn('status', [ListingStatus::Active->value, ListingStatus::Claimed->value])
            ->where('safe_until', '<=', now())
            ->get();

        $count = 0;

        foreach ($overdue as $listing) {
            DB::transaction(function () use ($listing, &$count) {
                $locked = FoodListing::query()->lockForUpdate()->find($listing->id);
                if (! $locked || ! in_array($locked->status, [ListingStatus::Active, ListingStatus::Claimed], true)) {
                    return;
                }

                $locked->forceFill([
                    'status' => ListingStatus::Expired,
                    'available_quantity' => 0,
                    'expired_at' => now(),
                ])->save();

                $activeClaims = $locked->claims()
                    ->with('claimant')
                    ->whereIn('status', ClaimStatus::activeValues())
                    ->get();

                foreach ($activeClaims as $claim) {
                    $claim->forceFill([
                        'status' => ClaimStatus::Released,
                        'concluded_at' => now(),
                    ])->save();

                    $claim->chatThread()?->update(['read_only' => true, 'closed_at' => now()]);

                    if ($claim->claimant) {
                        $this->notifications->send($claim->claimant, 'claim.released', [
                            'title' => $locked->title,
                            'reason' => 'listing expired',
                        ]);
                    }
                }

                if ($listing->donor) {
                    $this->notifications->send($listing->donor, 'listing.expired', [
                        'title' => $locked->title,
                    ]);
                }

                $count++;
            });
        }

        return $count;
    }

    /**
     * F-02: Archive terminal listings older than 30 days and write ArchiveLog entries.
     */
    public function archiveOldListings(int $olderThanDays = 30): int
    {
        $cutoff = now()->subDays($olderThanDays);

        $candidates = FoodListing::query()
            ->whereIn('status', [ListingStatus::Fulfilled->value, ListingStatus::Expired->value, ListingStatus::Removed->value])
            ->where('updated_at', '<=', $cutoff)
            ->get();

        $archived = 0;
        foreach ($candidates as $listing) {
            DB::transaction(function () use ($listing, &$archived) {
                $previous = $listing->status->value;
                $listing->forceFill(['status' => ListingStatus::Archived])->save();

                ArchiveLog::create([
                    'food_listing_id' => $listing->id,
                    'previous_status' => $previous,
                    'archived_at' => now(),
                ]);

                $archived++;
            });
        }

        return $archived;
    }

    /**
     * F-02: Admin force-expires a listing with an audit note.
     */
    public function forceExpire(FoodListing $listing, User $admin, string $note): FoodListing
    {
        return DB::transaction(function () use ($listing, $admin, $note) {
            $listing->forceFill([
                'status' => ListingStatus::Expired,
                'available_quantity' => 0,
                'expired_at' => now(),
            ])->save();

            $listing->claims()
                ->whereIn('status', ClaimStatus::activeValues())
                ->update([
                    'status' => ClaimStatus::Released->value,
                    'concluded_at' => now(),
                ]);

            $this->audit->log($admin, 'listing.force_expired', $listing, $note);

            if ($listing->donor) {
                $this->notifications->send($listing->donor, 'listing.expired', [
                    'title' => $listing->title,
                ]);
            }

            return $listing->fresh();
        });
    }

    /**
     * F-03: Create a recurring donation schedule + its template.
     *
     * @param  array<string, mixed>  $data
     */
    public function createRecurringSchedule(User $donor, array $data): DonationSchedule
    {
        return DB::transaction(function () use ($donor, $data) {
            $template = ScheduleTemplate::create([
                'user_id' => $donor->id,
                'food_category_id' => $data['food_category_id'],
                'title' => trim((string) $data['title']),
                'description' => $data['description'] ?? null,
                'quantity' => (float) $data['quantity'],
                'unit' => $data['unit'] ?? 'servings',
                'is_cooked' => (bool) ($data['is_cooked'] ?? false),
                'disclaimer_accepted' => (bool) ($data['disclaimer_accepted'] ?? true),
                'delivery_welcome' => (bool) ($data['delivery_welcome'] ?? false),
                'address' => trim((string) $data['address']),
                'lat' => (float) $data['lat'],
                'lng' => (float) $data['lng'],
                'allergen_tag_ids' => $data['allergen_tag_ids'] ?? [],
                'dietary_tag_ids' => $data['dietary_tag_ids'] ?? [],
            ]);

            return DonationSchedule::create([
                'user_id' => $donor->id,
                'schedule_template_id' => $template->id,
                'recurrence_days' => array_values(array_map('intval', $data['recurrence_days'])),
                'auto_post_time' => $data['auto_post_time'],
                'safe_duration_hours' => (float) $data['safe_duration_hours'],
                'status' => ScheduleStatus::Active,
            ]);
        });
    }

    /**
     * F-03: Check due recurring schedules, create awaiting_response occurrences, and auto-publish
     * any occurrence that received no response within 30 minutes.
     *
     * @return array{generated: int, auto_published: int}
     */
    public function processRecurringSchedules(): array
    {
        $now = now();
        $isoDay = (int) $now->isoWeekday();
        $generated = 0;
        $autoPublished = 0;

        // 1. Generate new occurrences whose auto_post_time has arrived today
        $schedules = DonationSchedule::query()
            ->with(['user', 'template'])
            ->where('status', ScheduleStatus::Active->value)
            ->get();

        foreach ($schedules as $schedule) {
            $days = array_map('intval', $schedule->recurrence_days ?? []);
            if (! in_array($isoDay, $days, true)) {
                continue;
            }

            $scheduledAt = $now->copy()->setTimeFromTimeString($schedule->auto_post_time);
            // Trigger if we are at or past scheduledAt (within same day) and not yet generated
            if ($now->lt($scheduledAt)) {
                continue;
            }

            $exists = ScheduleOccurrence::query()
                ->where('donation_schedule_id', $schedule->id)
                ->where('scheduled_at', $scheduledAt)
                ->exists();

            if ($exists) {
                continue;
            }

            $occurrence = ScheduleOccurrence::create([
                'donation_schedule_id' => $schedule->id,
                'scheduled_at' => $scheduledAt,
                'response_deadline' => $scheduledAt->copy()->addMinutes(30), // F-03: 30 min window
                'status' => OccurrenceStatus::AwaitingResponse,
            ]);

            if ($schedule->user && $schedule->template) {
                $this->notifications->send($schedule->user, 'schedule.confirm_prompt', [
                    'title' => $schedule->template->title,
                ], route('schedules.index'));
            }

            $generated++;
        }

        // 2. Auto-publish occurrences with no response after 30 minutes (F-03)
        $dueAutoPublish = ScheduleOccurrence::query()
            ->with(['schedule.user', 'schedule.template'])
            ->where('status', OccurrenceStatus::AwaitingResponse->value)
            ->where('response_deadline', '<=', $now)
            ->get();

        foreach ($dueAutoPublish as $occ) {
            $this->publishOccurrence($occ, OccurrenceStatus::AutoPublished);
            $autoPublished++;
        }

        return ['generated' => $generated, 'auto_published' => $autoPublished];
    }

    /**
     * F-03: Donor responds to a generated occurrence (confirm | adjust | skip).
     */
    public function respondToOccurrence(ScheduleOccurrence $occurrence, string $action, ?float $adjustedQuantity = null): ScheduleOccurrence
    {
        if ($occurrence->status !== OccurrenceStatus::AwaitingResponse) {
            throw ValidationException::withMessages(['occurrence' => 'This scheduled occurrence has already been processed.']);
        }

        if ($action === 'skip') {
            $occurrence->forceFill(['status' => OccurrenceStatus::Skipped])->save();

            return $occurrence->fresh();
        }

        if ($action === 'adjust' && $adjustedQuantity !== null) {
            $occurrence->adjusted_quantity = $adjustedQuantity;
            $occurrence->save();

            return $this->publishOccurrence($occurrence, OccurrenceStatus::Adjusted);
        }

        return $this->publishOccurrence($occurrence, OccurrenceStatus::Confirmed);
    }

    private function publishOccurrence(ScheduleOccurrence $occurrence, OccurrenceStatus $finalStatus): ScheduleOccurrence
    {
        $schedule = $occurrence->schedule;
        $template = $schedule->template;
        $donor = $schedule->user;

        $listing = $this->createListing($donor, [
            'food_category_id' => $template->food_category_id,
            'schedule_occurrence_id' => $occurrence->id,
            'title' => $template->title,
            'description' => $template->description,
            'quantity' => $occurrence->adjusted_quantity ?? $template->quantity,
            'unit' => $template->unit,
            'is_cooked' => $template->is_cooked,
            'prepared_at' => now(),
            'safe_until' => now()->addMinutes((int) round($schedule->safe_duration_hours * 60)),
            'photo_path' => $template->photo_path,
            'delivery_welcome' => $template->delivery_welcome,
            'disclaimer_accepted' => $template->disclaimer_accepted,
            'ingredients' => $template->ingredients,
            'preparation_conditions' => $template->preparation_conditions,
            'address' => $template->address,
            'lat' => $template->lat,
            'lng' => $template->lng,
            'allergen_tag_ids' => $template->allergen_tag_ids ?? [],
            'dietary_tag_ids' => $template->dietary_tag_ids ?? [],
        ]);

        $occurrence->forceFill([
            'status' => $finalStatus,
            'food_listing_id' => $listing->id,
        ])->save();

        return $occurrence->fresh('listing');
    }

    /**
     * Resize & optimize uploaded listing photo using Intervention Image v3 (F-01).
     */
    private function storeOptimizedPhoto(UploadedFile $photo): string
    {
        $filename = 'listings/'.uniqid('food_', true).'.jpg';

        try {
            $manager = new ImageManager(new GdDriver);
            $image = $manager->read($photo->getRealPath());
            $image->scaleDown(width: 1200, height: 1200);
            $encoded = $image->toJpeg(82);
            Storage::disk('public')->put($filename, (string) $encoded);

            return $filename;
        } catch (\Throwable) {
            return (string) $photo->store('listings', 'public');
        }
    }
}
