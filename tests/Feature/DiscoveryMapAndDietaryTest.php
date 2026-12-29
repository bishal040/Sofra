<?php

namespace Tests\Feature;

use App\Jobs\BatchProximityAlertsJob;
use App\Models\AllergenTag;
use App\Models\DietaryProfile;
use App\Models\FoodListing;
use App\Models\Notification;
use App\Models\User;
use App\Models\WatchZone;
use App\Services\GeoService;
use App\Services\NotificationEngine;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscoveryMapAndDietaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ReferenceDataSeeder::class);
    }

    public function test_f05_and_nfr10_public_geojson_never_exposes_exact_household_coordinates(): void
    {
        $household = User::factory()->householdDonor()->create();
        $restaurant = User::factory()->donor()->create();

        $hhListing = FoodListing::factory()->for($household, 'donor')->create([
            'title' => 'Household Rice',
            'address' => 'Secret Apartment 4B, Road 9, Dhanmondi',
            'lat' => 23.7461234,
            'lng' => 90.3742567,
            'approximate_lat' => 23.7479000,
            'approximate_lng' => 90.3760000,
        ]);

        $restListing = FoodListing::factory()->for($restaurant, 'donor')->create([
            'title' => 'Restaurant Curry',
            'address' => '12 Gulshan Ave',
            'lat' => 23.7925000,
            'lng' => 90.4078000,
            'approximate_lat' => 23.7925000,
            'approximate_lng' => 90.4078000,
        ]);

        $res = $this->getJson(route('map.geojson'))->assertOk();
        $body = $res->getContent();

        // NFR-10: exact household coordinates & secret address MUST NOT appear
        $this->assertStringNotContainsString('23.7461234', $body);
        $this->assertStringNotContainsString('90.3742567', $body);
        $this->assertStringNotContainsString('Secret Apartment 4B', $body);

        // Approximate household coordinates & exact restaurant coordinates DO appear
        $this->assertStringContainsString('23.7479', $body);
        $this->assertStringContainsString('12 Gulshan Ave', $body);

        // Also check Search JSON endpoint
        $searchJson = $this->getJson(route('search.index', ['lat' => 23.75, 'lng' => 90.38, 'radius_km' => 15]))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('23.7461234', $searchJson);
        $this->assertStringNotContainsString('Secret Apartment 4B', $searchJson);
    }

    public function test_f04_and_f22_dietary_allergen_auto_exclusion_and_override_warning(): void
    {
        $recipient = User::factory()->recipient()->create();
        $peanuts = AllergenTag::where('fda_code', 'PEANUTS')->firstOrFail();

        $profile = DietaryProfile::create(['user_id' => $recipient->id]);
        $profile->excludedAllergens()->sync([$peanuts->id]);

        $peanutListing = FoodListing::factory()->create([
            'title' => 'Peanut Satay Skewers',
            'approximate_lat' => 23.8105,
            'approximate_lng' => 90.4125,
        ]);
        $peanutListing->allergenTags()->sync([$peanuts->id]);

        $safeListing = FoodListing::factory()->create([
            'title' => 'Plain Steamed Rice',
            'approximate_lat' => 23.8105,
            'approximate_lng' => 90.4125,
        ]);

        // Default search auto-excludes peanut listing
        $default = $this->actingAs($recipient)->getJson(route('search.index', ['lat' => 23.8103, 'lng' => 90.4125, 'radius_km' => 10]))
            ->assertOk()
            ->json('data');

        $titles = array_column($default, 'title');
        $this->assertContains('Plain Steamed Rice', $titles);
        $this->assertNotContains('Peanut Satay Skewers', $titles);

        // Override toggle shows peanut listing with allergen warning
        $override = $this->actingAs($recipient)->getJson(route('search.index', [
            'lat' => 23.8103, 'lng' => 90.4125, 'radius_km' => 10, 'override_allergens' => 1,
        ]))->assertOk()->json('data');

        $peanutRow = collect($override)->firstWhere('title', 'Peanut Satay Skewers');
        $this->assertNotNull($peanutRow);
        $this->assertContains($peanuts->name, $peanutRow['allergen_warnings']);
    }

    public function test_f06_watch_zones_max_3_limit_and_batched_proximity_alerts(): void
    {
        $recipient = User::factory()->recipient()->create();

        for ($i = 1; $i <= 3; $i++) {
            $this->actingAs($recipient)->post(route('alerts.store'), [
                'label' => "Zone {$i}",
                'center_lat' => 23.8103,
                'center_lng' => 90.4125,
                'radius_km' => 3.0,
            ])->assertRedirect();
        }
        $this->assertSame(3, WatchZone::where('user_id', $recipient->id)->count());

        // 4th zone rejected (boundary)
        $this->actingAs($recipient)->post(route('alerts.store'), [
            'label' => 'Zone 4',
            'center_lat' => 23.8103,
            'center_lng' => 90.4125,
            'radius_km' => 3.0,
        ])->assertSessionHasErrors('zone');

        // Two new listings within zone produce ONE batched notification per zone (not 2 separate per listing)
        FoodListing::factory()->count(2)->create([
            'lat' => 23.8110,
            'lng' => 90.4130,
            'approximate_lat' => 23.8110,
            'approximate_lng' => 90.4130,
            'alerts_dispatched_at' => null,
        ]);

        app(BatchProximityAlertsJob::class)->handle(app(GeoService::class), app(NotificationEngine::class));

        $alerts = Notification::where('user_id', $recipient->id)->where('type', 'proximity.batch')->get();
        $this->assertCount(3, $alerts); // 1 batched alert per saved watch zone
        $this->assertStringContainsString('2 new listing(s)', $alerts->first()->body);
    }
}
