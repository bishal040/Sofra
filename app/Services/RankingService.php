<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Models\DietaryProfile;
use App\Models\FoodListing;
use App\Models\SearchLog;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Multi-criteria food search with composite ranking (F-04) and dietary/allergen filtering (F-22).
 *
 * Score = w_prox * proximity(Haversine) + w_urg * urgency + w_qty * quantity + w_rep * reputation
 * Default weights: 0.40 / 0.30 / 0.15 / 0.15 (read from SystemSetting, admin-configurable).
 * Paginated at 20 per page.
 */
class RankingService
{
    public const PAGE_SIZE = 20;

    public function __construct(
        private readonly GeoService $geo,
    ) {}

    /**
     * Pure composite score calculation (0..1) — unit-tested directly.
     */
    public function computeScore(
        float $distanceKm,
        float $maxRadiusKm,
        int $remainingMinutes,
        float $quantity,
        ?float $reputationScore,
        ?array $weights = null,
    ): float {
        $w = $weights ?? $this->weights();

        // Proximity: 1.0 at 0 km, 0.0 at >= maxRadiusKm
        $proximity = $maxRadiusKm > 0 ? max(0.0, min(1.0, 1.0 - ($distanceKm / $maxRadiusKm))) : 1.0;

        // Urgency: higher score for food expiring sooner (within 12 hours -> 1.0 at 0 min, 0.0 at >= 720 min)
        $urgency = max(0.0, min(1.0, 1.0 - ($remainingMinutes / 720.0)));

        // Quantity: normalized against 20 servings cap
        $quantityNorm = max(0.0, min(1.0, $quantity / 20.0));

        // Reputation: 1..5 scale normalized to 0..1 (neutral 3.5 -> 0.70 if unrated)
        $rep = $reputationScore ?? 3.5;
        $reputationNorm = max(0.0, min(1.0, $rep / 5.0));

        $score = ($w['proximity'] * $proximity)
            + ($w['urgency'] * $urgency)
            + ($w['quantity'] * $quantityNorm)
            + ($w['reputation'] * $reputationNorm);

        return round($score, 4);
    }

    /**
     * @return array{proximity: float, urgency: float, quantity: float, reputation: float}
     */
    public function weights(): array
    {
        return [
            'proximity' => (float) SystemSetting::getValue('ranking.weight_proximity', 0.40),
            'urgency' => (float) SystemSetting::getValue('ranking.weight_urgency', 0.30),
            'quantity' => (float) SystemSetting::getValue('ranking.weight_quantity', 0.15),
            'reputation' => (float) SystemSetting::getValue('ranking.weight_reputation', 0.15),
        ];
    }

    /**
     * F-22: Save a recipient's dietary tag preferences and 9 FDA allergen exclusions.
     *
     * @param  array<int, int>  $dietaryTagIds
     * @param  array<int, int>  $allergenTagIds
     */
    public function updateDietaryProfile(User $user, array $dietaryTagIds = [], array $allergenTagIds = []): DietaryProfile
    {
        $profile = DietaryProfile::firstOrCreate(['user_id' => $user->id]);
        $profile->dietaryTags()->sync($dietaryTagIds);
        $profile->excludedAllergens()->sync($allergenTagIds);

        return $profile->fresh(['dietaryTags', 'excludedAllergens']);
    }

    /**
     * Execute ranked search with filters and dietary/allergen profile integration (F-04, F-22).
     *
     * @param  array<string, mixed>  $filters
     */
    public function search(?User $user, array $filters = []): LengthAwarePaginator
    {
        $startedAt = microtime(true);

        $lat = isset($filters['lat']) && $filters['lat'] !== '' ? (float) $filters['lat'] : (float) config('sofra.default_center.lat');
        $lng = isset($filters['lng']) && $filters['lng'] !== '' ? (float) $filters['lng'] : (float) config('sofra.default_center.lng');
        $radiusKm = isset($filters['radius_km']) && $filters['radius_km'] !== '' ? (float) $filters['radius_km'] : 15.0;
        $page = max(1, (int) ($filters['page'] ?? 1));
        $overrideAllergens = filter_var($filters['override_allergens'] ?? false, FILTER_VALIDATE_BOOLEAN);

        // Bounding box pre-filter on approximate_lat/lng for NFR-2 (<= 2s at 10K listings)
        $latDelta = $radiusKm / 111.0;
        $lngDelta = $radiusKm / max(1.0, 111.0 * cos(deg2rad($lat)));

        $query = FoodListing::query()
            ->select([
                'id', 'user_id', 'food_category_id', 'title', 'description', 'quantity', 'available_quantity',
                'unit', 'is_cooked', 'safe_until', 'photo_path', 'status', 'delivery_welcome', 'caution',
                'approximate_lat', 'approximate_lng', 'lat', 'lng', 'address', 'published_at',
            ])
            ->with([
                'donor:id,role,name,display_name,donor_type,reputation_score,anonymous_leaderboard,anonymous_alias',
                'category:id,name,slug',
                'allergenTags:id,name,fda_code',
                'dietaryTags:id,name,slug',
            ])
            ->where('status', ListingStatus::Active->value)
            ->where('under_review', false)
            ->where('available_quantity', '>', 0)
            ->where('safe_until', '>', now())
            ->whereBetween('approximate_lat', [$lat - $latDelta, $lat + $latDelta])
            ->whereBetween('approximate_lng', [$lng - $lngDelta, $lng + $lngDelta]);

        if (! empty($filters['q'])) {
            $kw = '%'.trim((string) $filters['q']).'%';
            $query->where(function ($q) use ($kw) {
                $q->where('title', 'like', $kw)->orWhere('description', 'like', $kw);
            });
        }

        if (! empty($filters['category_id'])) {
            $query->where('food_category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['min_quantity'])) {
            $query->where('available_quantity', '>=', (float) $filters['min_quantity']);
        }

        if (! empty($filters['min_remaining_minutes'])) {
            $query->where('safe_until', '>=', now()->addMinutes((int) $filters['min_remaining_minutes']));
        }

        if (! empty($filters['delivery_welcome'])) {
            $query->where('delivery_welcome', true);
        }

        // Dietary tag filter (explicit filter or user's DietaryProfile)
        $dietaryTagIds = ! empty($filters['dietary_tag_ids'])
            ? array_map('intval', (array) $filters['dietary_tag_ids'])
            : [];

        $excludedAllergenIds = [];
        if ($user) {
            $profile = $user->dietaryProfile()->with(['dietaryTags:id', 'excludedAllergens:id'])->first();
            if ($profile) {
                if ($dietaryTagIds === [] && ! $overrideAllergens) {
                    $dietaryTagIds = $profile->dietaryTags->pluck('id')->all();
                }
                $excludedAllergenIds = $profile->excludedAllergens->pluck('id')->all();
            }
        }

        if ($dietaryTagIds !== []) {
            $query->whereHas('dietaryTags', fn ($q) => $q->whereIn('dietary_tags.id', $dietaryTagIds));
        }

        // F-22: auto-exclude allergens unless override toggle is enabled
        if ($excludedAllergenIds !== [] && ! $overrideAllergens) {
            $query->whereDoesntHave('allergenTags', fn ($q) => $q->whereIn('allergen_tags.id', $excludedAllergenIds));
        }

        $candidates = $query->get();
        $weights = $this->weights();

        $scored = $candidates->map(function (FoodListing $listing) use ($lat, $lng, $radiusKm, $weights, $excludedAllergenIds) {
            $coords = $listing->publicCoordinates();
            $distance = $this->geo->haversineKm($lat, $lng, $coords['lat'], $coords['lng']);
            if ($distance > $radiusKm) {
                return null;
            }

            $remaining = $listing->remainingMinutes();
            $score = $this->computeScore(
                $distance,
                $radiusKm,
                $remaining,
                (float) $listing->available_quantity,
                $listing->donor?->reputation_score,
                $weights,
            );

            // Attach computed display attributes (non-persisted)
            $listing->setAttribute('distance_km', round($distance, 2));
            $listing->setAttribute('composite_score', $score);

            $matchedAllergens = $excludedAllergenIds !== []
                ? $listing->allergenTags->whereIn('id', $excludedAllergenIds)->pluck('name')->values()->all()
                : [];
            $listing->setAttribute('allergen_warnings', $matchedAllergens);

            return $listing;
        })
            ->filter()
            ->sortByDesc('composite_score')
            ->values();

        $total = $scored->count();
        $items = $scored->forPage($page, self::PAGE_SIZE)->values();

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        SearchLog::create([
            'user_id' => $user?->id,
            'keywords' => $filters['q'] ?? null,
            'filters' => array_filter($filters, fn ($v) => $v !== null && $v !== ''),
            'radius_km' => $radiusKm,
            'min_quantity' => ! empty($filters['min_quantity']) ? (float) $filters['min_quantity'] : null,
            'min_remaining_minutes' => ! empty($filters['min_remaining_minutes']) ? (int) $filters['min_remaining_minutes'] : null,
            'override_allergens' => $overrideAllergens,
            'page' => $page,
            'result_count' => $total,
            'duration_ms' => $durationMs,
            'searched_at' => now(),
        ]);

        return new LengthAwarePaginator(
            $items,
            $total,
            self::PAGE_SIZE,
            $page,
            ['path' => request()->url(), 'query' => request()->query()],
        );
    }
}
