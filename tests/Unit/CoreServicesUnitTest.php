<?php

namespace Tests\Unit;

use App\Services\ContentFilterService;
use App\Services\GamificationService;
use App\Services\GeoService;
use App\Services\ImpactCalculator;
use App\Services\NotificationEngine;
use App\Services\PointEngine;
use App\Services\RankingService;
use App\Services\ReputationService;
use Mockery;
use Tests\TestCase;

class CoreServicesUnitTest extends TestCase
{
    public function test_haversine_distance_is_accurate(): void
    {
        $geo = new GeoService;
        // Dhaka (Dhanmondi 23.7461, 90.3742) to Gulshan (23.7925, 90.4078) ≈ 6.2 km
        $dist = $geo->haversineKm(23.7461, 90.3742, 23.7925, 90.4078);
        $this->assertGreaterThan(5.5, $dist);
        $this->assertLessThan(7.0, $dist);
        $this->assertSame(0.0, $geo->haversineKm(23.8103, 90.4125, 23.8103, 90.4125));
    }

    public function test_household_privacy_offset_is_approximately_200_meters(): void
    {
        $geo = new GeoService;
        $offset = $geo->offsetCoordinates(23.8103, 90.4125, 200);
        $distMeters = $geo->haversineKm(23.8103, 90.4125, $offset['lat'], $offset['lng']) * 1000;

        $this->assertGreaterThanOrEqual(140, $distMeters);
        $this->assertLessThanOrEqual(260, $distMeters);
    }

    public function test_nearest_neighbor_route_ordering(): void
    {
        $geo = new GeoService;
        $stops = [
            ['id' => 'far', 'lat' => 23.8800, 'lng' => 90.4000],
            ['id' => 'near', 'lat' => 23.7500, 'lng' => 90.3800],
            ['id' => 'mid', 'lat' => 23.8100, 'lng' => 90.4000],
        ];
        $ordered = $geo->orderNearestNeighbor(23.7461, 90.3742, $stops);

        $this->assertSame(['near', 'mid', 'far'], array_column($ordered, 'id'));
    }

    public function test_ranking_composite_score_follows_40_30_15_15_weights(): void
    {
        $ranking = new RankingService(new GeoService);
        $weights = ['proximity' => 0.40, 'urgency' => 0.30, 'quantity' => 0.15, 'reputation' => 0.15];

        // Ideal listing: 0 km, 0 min left, 20 qty, 5.0 rep => 1.0
        $perfect = $ranking->computeScore(0.0, 10.0, 0, 20.0, 5.0, $weights);
        $this->assertSame(1.0, $perfect);

        // Closer & more urgent listing scores higher than farther & less urgent
        $closeUrgent = $ranking->computeScore(1.0, 10.0, 60, 10.0, 4.5, $weights);
        $farRelaxed = $ranking->computeScore(9.0, 10.0, 600, 10.0, 4.5, $weights);
        $this->assertGreaterThan($farRelaxed, $closeUrgent);
    }

    public function test_reputation_exponential_decay_weights_recent_ratings_more_heavily(): void
    {
        $service = new ReputationService(
            Mockery::mock(PointEngine::class),
            Mockery::mock(NotificationEngine::class),
        );

        // Newest ratings are 5, oldest are 1 => decayed average > simple average (3.0)
        $improving = $service->calculateDecayedAverage([5, 5, 5, 1, 1, 1]);
        // Newest ratings are 1, oldest are 5 => decayed average < simple average (3.0)
        $declining = $service->calculateDecayedAverage([1, 1, 1, 5, 5, 5]);

        $this->assertGreaterThan(3.0, $improving);
        $this->assertLessThan(3.0, $declining);
    }

    public function test_content_filter_redacts_phones_emails_and_urls(): void
    {
        $filter = new ContentFilterService;
        $res = $filter->filter('Call me at +880 1712-345678 or email test@example.com or visit https://evil.example.com/meet');

        $this->assertTrue($res['redacted']);
        $this->assertStringNotContainsString('1712', $res['body']);
        $this->assertStringNotContainsString('test@example.com', $res['body']);
        $this->assertStringNotContainsString('evil.example.com', $res['body']);
        $this->assertStringContainsString(ContentFilterService::REDACTION_PLACEHOLDER, $res['body']);

        $clean = $filter->filter('I will arrive near the main gate in 10 minutes.');
        $this->assertFalse($clean['redacted']);
    }

    public function test_impact_calculator_converts_kg_to_co2e_at_2_5_factor(): void
    {
        $calc = new ImpactCalculator(Mockery::mock(GamificationService::class));
        $kg = $calc->convertQuantity(10.0, 'kg', 2.5, 0.4);

        $this->assertSame(10.0, $kg['food_kg']);
        $this->assertSame(25.0, $kg['co2_kg']);
        $this->assertSame(25.0, $kg['meals']);
    }
}
