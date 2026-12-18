<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\DeliveryStatus;
use App\Models\FoodListing;
use App\Models\User;
use App\Models\WatchZone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * Spatial calculations (Haversine), privacy pin offsets (F-05, NFR-10),
 * Nominatim geocoding (1 req/sec + cached), watch-zone matching (F-06),
 * and nearest-neighbour route ordering for NGO collections (F-14).
 */
class GeoService
{
    private const EARTH_RADIUS_KM = 6371.0;

    public const MAX_WATCH_ZONES = 3; // F-06

    /**
     * F-06: Create a proximity alert watch zone (max 3 per user, radius 0.5-10 km).
     *
     * @param  array{label?: ?string, center_lat: float|numeric, center_lng: float|numeric, radius_km: float|numeric}  $data
     */
    public function createWatchZone(User $user, array $data): WatchZone
    {
        $count = WatchZone::query()->where('user_id', $user->id)->count();
        if ($count >= self::MAX_WATCH_ZONES) {
            throw ValidationException::withMessages([
                'zone' => 'You may save at most '.self::MAX_WATCH_ZONES.' watch zones.',
            ]);
        }

        return WatchZone::create([
            'user_id' => $user->id,
            'label' => $data['label'] ?? null,
            'center_lat' => (float) $data['center_lat'],
            'center_lng' => (float) $data['center_lng'],
            'radius_km' => (float) $data['radius_km'],
            'active' => true,
        ]);
    }

    public function deleteWatchZone(User $user, WatchZone $zone): void
    {
        if ($zone->user_id !== $user->id) {
            abort(403);
        }

        $zone->delete();
    }

    /**
     * Haversine great-circle distance in kilometres.
     */
    public function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::EARTH_RADIUS_KM * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Offset a household donor's coordinates by ~200m (150-250m random bearing) so exact location
     * is never exposed in public map/search responses (F-05, NFR-10).
     *
     * @return array{lat: float, lng: float}
     */
    public function offsetCoordinates(float $lat, float $lng, ?int $meters = null): array
    {
        $base = $meters ?? (int) config('sofra.geocoding.privacy_offset_meters', 200);
        // Randomize distance slightly around ~200m (160m..240m) and random bearing 0..2pi
        $distanceM = $base * (random_int(80, 120) / 100);
        $bearing = deg2rad(random_int(0, 359));

        $dLat = ($distanceM * cos($bearing)) / 111320.0;
        $cosLat = max(0.01, cos(deg2rad($lat)));
        $dLng = ($distanceM * sin($bearing)) / (111320.0 * $cosLat);

        return [
            'lat' => round($lat + $dLat, 7),
            'lng' => round($lng + $dLng, 7),
        ];
    }

    /**
     * Geocode a text address via OpenStreetMap Nominatim (cached 30 days, proper User-Agent).
     *
     * @return array{lat: float, lng: float, display_name?: string}|null
     */
    public function geocode(string $address): ?array
    {
        $normalized = mb_strtolower(trim($address));
        if ($normalized === '' || config('sofra.geocoding.driver') === 'null') {
            return null;
        }

        $cacheKey = 'geocode:'.sha1($normalized);

        return Cache::remember($cacheKey, now()->addDays(30), function () use ($address) {
            try {
                $response = Http::timeout(5)
                    ->withHeaders(['User-Agent' => config('sofra.geocoding.user_agent')])
                    ->get(rtrim((string) config('sofra.geocoding.nominatim_url'), '/').'/search', [
                        'q' => $address,
                        'format' => 'json',
                        'limit' => 1,
                    ]);

                if ($response->successful()) {
                    $first = $response->json()[0] ?? null;
                    if ($first && isset($first['lat'], $first['lon'])) {
                        return [
                            'lat' => (float) $first['lat'],
                            'lng' => (float) $first['lon'],
                            'display_name' => (string) ($first['display_name'] ?? $address),
                        ];
                    }
                }
            } catch (\Throwable) {
                return null;
            }

            return null;
        });
    }

    /**
     * True if a listing's public pin lies inside the watch zone's radius (F-06).
     */
    public function withinWatchZone(WatchZone $zone, FoodListing $listing): bool
    {
        $coords = $listing->publicCoordinates();

        return $this->haversineKm($zone->center_lat, $zone->center_lng, $coords['lat'], $coords['lng']) <= (float) $zone->radius_km;
    }

    /**
     * Whether $viewer is allowed to see the exact address & exact coordinates of $listing (F-05, NFR-10).
     * Restaurant listings are public; household listings require confirmed claimant, assigned volunteer, donor, or admin.
     */
    public function canViewExactLocation(?User $viewer, FoodListing $listing): bool
    {
        $listing->loadMissing('donor');

        if ($listing->donor && ! $listing->donor->isHouseholdDonor()) {
            return true;
        }

        if (! $viewer) {
            return false;
        }

        if ($viewer->id === $listing->user_id || $viewer->isAdmin()) {
            return true;
        }

        $hasConfirmedClaim = $listing->claims()
            ->where('user_id', $viewer->id)
            ->whereIn('status', [ClaimStatus::Confirmed->value, ClaimStatus::Fulfilled->value, ClaimStatus::Disputed->value])
            ->exists();

        if ($hasConfirmedClaim) {
            return true;
        }

        return $listing->claims()
            ->whereHas('deliveryAssignment', function ($q) use ($viewer) {
                $q->where('volunteer_id', $viewer->id)
                    ->whereIn('status', [
                        DeliveryStatus::Accepted->value,
                        DeliveryStatus::EnRoute->value,
                        DeliveryStatus::PickedUp->value,
                        DeliveryStatus::Delivered->value,
                    ]);
            })
            ->exists();
    }

    /**
     * Build a GeoJSON FeatureCollection for active listings — NEVER leaking household exact coords (F-05, NFR-10).
     *
     * @param  Collection<int, FoodListing>  $listings
     * @return array<string, mixed>
     */
    public function toPublicGeoJson(Collection $listings): array
    {
        $features = $listings->map(function (FoodListing $listing) {
            $coords = $listing->publicCoordinates();

            return [
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [$coords['lng'], $coords['lat']],
                ],
                'properties' => [
                    'id' => $listing->id,
                    'title' => $listing->title,
                    'category' => $listing->category?->name,
                    'quantity' => (float) $listing->available_quantity,
                    'unit' => $listing->unit,
                    'safe_until' => $listing->safe_until?->toIso8601String(),
                    'remaining_minutes' => $listing->remainingMinutes(),
                    'caution' => (bool) $listing->caution,
                    'delivery_welcome' => (bool) $listing->delivery_welcome,
                    'is_approximate' => $coords['is_approximate'],
                    'donor_type' => $listing->donor?->donor_type?->value,
                    'donor_name' => $listing->donor?->publicName(),
                    // Household exact address is redacted until claim confirmation (F-05)
                    'address_display' => $coords['is_approximate']
                        ? 'Approximate area (exact address revealed after claim)'
                        : $listing->address,
                    'url' => route('listings.show', $listing),
                ],
            ];
        })->values()->all();

        return [
            'type' => 'FeatureCollection',
            'features' => $features,
        ];
    }

    /**
     * Nearest-neighbour greedy route ordering for NGO bulk collection stops (F-14).
     *
     * @param  array<int, array{id: int|string, lat: float, lng: float}>  $stops
     * @return array<int, array{id: int|string, lat: float, lng: float, distance_from_prev_km: float}>
     */
    public function orderNearestNeighbor(float $startLat, float $startLng, array $stops): array
    {
        $remaining = array_values($stops);
        $ordered = [];
        $curLat = $startLat;
        $curLng = $startLng;

        while ($remaining !== []) {
            $bestIndex = 0;
            $bestDist = PHP_FLOAT_MAX;

            foreach ($remaining as $idx => $stop) {
                $d = $this->haversineKm($curLat, $curLng, (float) $stop['lat'], (float) $stop['lng']);
                if ($d < $bestDist) {
                    $bestDist = $d;
                    $bestIndex = $idx;
                }
            }

            $chosen = $remaining[$bestIndex];
            $chosen['distance_from_prev_km'] = round($bestDist, 2);
            $ordered[] = $chosen;
            $curLat = (float) $chosen['lat'];
            $curLng = (float) $chosen['lng'];
            array_splice($remaining, $bestIndex, 1);
        }

        return $ordered;
    }
}
