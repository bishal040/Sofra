<?php

namespace Tests\Feature;

use App\Enums\AbuseFlagStatus;
use App\Enums\CollectionStopStatus;
use App\Enums\DeliveryStatus;
use App\Enums\ListingStatus;
use App\Enums\ModerationFlagStatus;
use App\Enums\ModerationSeverity;
use App\Enums\PointStatus;
use App\Models\AbuseFlag;
use App\Models\Claim;
use App\Models\CollectionOccurrence;
use App\Models\Dispute;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Models\ModerationFlag;
use App\Models\User;
use App\Models\UserReport;
use App\Services\ClaimService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArchitectureCompletenessAndPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_pages_and_role_dashboards_render_cleanly_with_demo_seed(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@sofra.test')->firstOrFail();
        $restaurant = User::where('email', 'restaurant@sofra.test')->firstOrFail();
        $household = User::where('email', 'household@sofra.test')->firstOrFail();
        $recipient = User::where('email', 'recipient@sofra.test')->firstOrFail();
        $volunteer = User::where('email', 'volunteer@sofra.test')->firstOrFail();
        $ngo = User::where('email', 'ngo@sofra.test')->firstOrFail();

        $listing = FoodListing::where('status', ListingStatus::Active->value)->firstOrFail();
        $claim = Claim::where('user_id', $recipient->id)->firstOrFail();
        $dispute = Dispute::firstOrFail();

        // Public pages
        $this->get('/')->assertOk();
        $this->get('/map')->assertOk();
        $this->getJson('/api/map/listings')->assertOk();
        $this->get('/search')->assertOk();
        $this->get(route('listings.show', $listing))->assertOk();

        // Donor pages
        $this->actingAs($restaurant)->get('/dashboard')->assertOk();
        $this->actingAs($restaurant)->get('/listings')->assertOk();
        $this->actingAs($restaurant)->get('/listings/create')->assertOk();
        $this->actingAs($restaurant)->get('/schedules')->assertOk();
        $this->actingAs($restaurant)->get('/donor/ngo-stops')->assertOk();
        $this->actingAs($restaurant)->get('/dashboard/impact')->assertOk();
        $this->actingAs($household)->get('/dashboard')->assertOk();

        // Recipient pages
        $this->actingAs($recipient)->get('/dashboard')->assertOk();
        $this->actingAs($recipient)->get('/claims')->assertOk();
        $this->actingAs($recipient)->get(route('claims.show', $claim))->assertOk();
        $this->actingAs($recipient)->get('/dietary')->assertOk();
        $this->actingAs($recipient)->get('/alerts')->assertOk();
        $this->actingAs($recipient)->get('/notifications')->assertOk();
        $this->actingAs($recipient)->getJson('/api/notifications/poll')->assertOk();
        $this->actingAs($recipient)->get('/points')->assertOk();
        $this->actingAs($recipient)->get('/badges')->assertOk();
        $this->actingAs($recipient)->get('/leaderboard')->assertOk();
        $this->actingAs($recipient)->get('/disputes')->assertOk();

        // Volunteer pages
        $this->actingAs($volunteer)->get('/dashboard')->assertOk();
        $this->actingAs($volunteer)->get('/volunteer/deliveries')->assertOk();
        $this->actingAs($volunteer)->get('/alerts')->assertOk();

        // NGO pages
        $this->actingAs($ngo)->get('/dashboard')->assertOk();
        $this->actingAs($ngo)->get('/ngo/collections')->assertOk();
        $this->actingAs($ngo)->get('/claims')->assertOk();

        // Admin pages
        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/console')->assertOk();
        $this->actingAs($admin)->get('/admin/analytics')->assertOk();
        $this->actingAs($admin)->get(route('disputes.show', $dispute))->assertOk();
    }

    public function test_f16_high_risk_category_enforces_required_preparation_conditions_disclosure(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $donor = User::factory()->donor()->create();
        $highRisk = FoodCategory::where('slug', 'high-risk-raw')->firstOrFail();

        // Missing preparation_conditions -> rejected by FoodSafetyRule
        $this->actingAs($donor)->post('/listings', [
            'title' => 'Fresh Hilsha Fish Fillets',
            'food_category_id' => $highRisk->id,
            'quantity' => 6,
            'unit' => 'kg',
            'is_cooked' => false,
            'prepared_at' => now()->subMinutes(15)->toDateTimeString(),
            'safe_until' => now()->addHours(4)->toDateTimeString(),
            'address' => 'Karwan Bazar, Dhaka',
            'lat' => 23.7516,
            'lng' => 90.3943,
        ])->assertSessionHasErrors('preparation_conditions');

        // Disclosed preparation_conditions -> published with caution = true
        $this->actingAs($donor)->post('/listings', [
            'title' => 'Fresh Hilsha Fish Fillets',
            'food_category_id' => $highRisk->id,
            'quantity' => 6,
            'unit' => 'kg',
            'is_cooked' => false,
            'prepared_at' => now()->subMinutes(15)->toDateTimeString(),
            'safe_until' => now()->addHours(4)->toDateTimeString(),
            'preparation_conditions' => 'Packed on ice at 2°C inside insulated box',
            'address' => 'Karwan Bazar, Dhaka',
            'lat' => 23.7516,
            'lng' => 90.3943,
        ])->assertRedirect();

        $this->assertDatabaseHas('food_listings', [
            'title' => 'Fresh Hilsha Fish Fillets',
            'caution' => true,
        ]);
    }

    public function test_f10_device_ip_collusion_withholds_points_and_admin_can_release(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $admin = User::factory()->admin()->create();
        $donor = User::factory()->donor()->create(['last_ip' => '203.0.113.42']);
        $recipient = User::factory()->recipient()->create();
        $listing = FoodListing::factory()->for($donor, 'donor')->create([
            'quantity' => 5,
            'available_quantity' => 5,
            'published_at' => now()->subMinutes(30),
        ]);

        $claims = app(ClaimService::class);
        // Same non-local IP as donor -> triggers checkDeviceIpCollusion
        $claim = $claims->createClaim($recipient, $listing, 3, false, null, null, null, '203.0.113.42');
        $claims->verifyDirectPickupCode($claim, $donor, $claim->verificationCode->code);

        $this->assertDatabaseHas('point_transactions', [
            'claim_id' => $claim->id,
            'status' => PointStatus::Withheld->value,
        ]);
        $flag = AbuseFlag::where('user_id', $donor->id)->firstOrFail();
        $this->assertSame(AbuseFlagStatus::Open, $flag->status);
        $this->assertSame(0, $donor->fresh()->total_points);

        // Admin releases withheld points
        $this->actingAs($admin)->post(route('admin.abuse.review', $flag), [
            'decision' => 'release',
        ])->assertRedirect();

        $this->assertSame(AbuseFlagStatus::Released, $flag->fresh()->status);
        $this->assertSame(10, $donor->fresh()->total_points);
    }

    public function test_f13_volunteer_en_route_and_f08_recipient_receipt_acknowledgement(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $donor = User::factory()->donor()->create();
        $recipient = User::factory()->recipient()->create();
        $volunteer = User::factory()->volunteer()->create();
        $listing = FoodListing::factory()->for($donor, 'donor')->create(['delivery_welcome' => true]);

        $claims = app(ClaimService::class);
        $claim = $claims->createClaim($recipient, $listing, 2, true, 'Uttara Sector 4');
        $assignment = $claims->acceptDeliveryAssignment($claim->deliveryAssignment, $volunteer);

        $this->actingAs($volunteer)->post(route('volunteer.en_route', $assignment))->assertRedirect();
        $this->assertSame(DeliveryStatus::EnRoute, $assignment->fresh()->status);

        $this->actingAs($recipient)->post(route('handoff.confirm_receipt', $claim))->assertRedirect();
        $this->assertNotNull($claim->fresh()->recipient_confirmed_at);
    }

    public function test_f14_ngo_declined_stop_excluded_and_5_wrong_codes_locks_stop(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $ngo = User::factory()->ngo()->create();
        $d1 = User::factory()->donor()->create(['ngo_opt_in' => true]);
        $d2 = User::factory()->donor()->create(['ngo_opt_in' => true]);

        $this->actingAs($ngo)->post(route('ngo.store'), [
            'name' => 'Mirpur Route',
            'collection_day' => 3,
            'collection_time' => '17:00',
            'capacity' => 80,
            'start_lat' => 23.8103,
            'start_lng' => 90.4125,
            'donor_ids' => [$d1->id, $d2->id],
        ])->assertRedirect();

        $occ = CollectionOccurrence::with('stops.verificationCode')->firstOrFail();
        $stop1 = $occ->stops->firstWhere('donor_id', $d1->id);
        $stop2 = $occ->stops->firstWhere('donor_id', $d2->id);

        // Donor 1 declines -> excluded (route_order = 0), Donor 2 re-ordered to #1
        $this->actingAs($d1)->post(route('ngo.donor.confirm', $stop1), ['action' => 'decline'])->assertRedirect();
        $this->assertSame(CollectionStopStatus::Declined, $stop1->fresh()->status);
        $this->assertSame(0, $stop1->fresh()->route_order);
        $this->assertSame(1, $stop2->fresh()->route_order);

        // 5 wrong attempts on Stop 2 locks its VerificationCode
        $claims = app(ClaimService::class);
        $wrong = $stop2->verificationCode->code === '000000' ? '999999' : '000000';
        for ($i = 1; $i <= 5; $i++) {
            try {
                $claims->verifyCollectionStop($stop2->fresh(), $ngo, $wrong);
            } catch (ValidationException) {
            }
        }
        $this->assertTrue($stop2->verificationCode->fresh()->locked);
    }

    public function test_f23_admin_org_verification_user_report_and_bulk_moderation(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $admin = User::factory()->admin()->create();
        $ngo = User::factory()->ngo()->create(['organization_verified' => false]);
        $reporter = User::factory()->recipient()->create();

        // Admin approves NGO verification
        $this->actingAs($admin)->post(route('admin.users.action', $ngo), [
            'action' => 'verify_org',
            'reason' => 'Registration documents verified',
        ])->assertRedirect();
        $this->assertTrue($ngo->fresh()->organization_verified);

        // User report submitted and resolved
        $this->actingAs($reporter)->post(route('user_reports.store'), [
            'reported_user_id' => $ngo->id,
            'reason' => 'late_arrival',
            'description' => 'Arrived 45 minutes after scheduled window.',
        ])->assertRedirect();

        $report = UserReport::firstOrFail();
        $this->actingAs($admin)->post(route('admin.user_reports.review', $report), [
            'status' => 'resolved',
            'notes' => 'Reminded partner of window.',
        ])->assertRedirect();
        $this->assertSame('resolved', $report->fresh()->status);

        // Bulk moderation review
        $l1 = FoodListing::factory()->create(['under_review' => true]);
        $l2 = FoodListing::factory()->create(['under_review' => true]);
        $f1 = ModerationFlag::create(['food_listing_id' => $l1->id, 'rule_triggered' => 'duplicate', 'severity' => ModerationSeverity::High, 'status' => ModerationFlagStatus::Pending]);
        $f2 = ModerationFlag::create(['food_listing_id' => $l2->id, 'rule_triggered' => 'duplicate', 'severity' => ModerationSeverity::High, 'status' => ModerationFlagStatus::Pending]);

        $this->actingAs($admin)->post(route('admin.flags.bulk_review'), [
            'flag_ids' => [$f1->id, $f2->id],
            'decision' => 'approve',
        ])->assertRedirect();

        $this->assertFalse($l1->fresh()->under_review);
        $this->assertFalse($l2->fresh()->under_review);
    }

    public function test_nfr2_search_api_completes_within_2_seconds_at_10000_listings(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $donor = User::factory()->donor()->create();
        $cat = FoodCategory::firstOrFail();
        $now = now()->toDateTimeString();
        $safe = now()->addHours(6)->toDateTimeString();

        // Bulk insert 10,000 listings spread across Bangladesh (lat 22.0..25.5, lng 88.5..92.0)
        $batch = [];
        for ($i = 1; $i <= 10000; $i++) {
            $lat = round(22.0 + (($i % 3500) / 1000.0), 6);
            $lng = round(88.5 + ((($i * 7) % 3500) / 1000.0), 6);
            $batch[] = [
                'user_id' => $donor->id,
                'food_category_id' => $cat->id,
                'title' => "Surplus Meal #{$i}",
                'quantity' => 8,
                'available_quantity' => 8,
                'fulfilled_quantity' => 0,
                'unit' => 'servings',
                'is_cooked' => true,
                'prepared_at' => $now,
                'safe_until' => $safe,
                'status' => ListingStatus::Active->value,
                'delivery_welcome' => true,
                'disclaimer_accepted' => true,
                'pickup_window_minutes' => 120,
                'partial_claims_allowed' => true,
                'caution' => false,
                'under_review' => false,
                'address' => 'Dhaka',
                'lat' => $lat,
                'lng' => $lng,
                'approximate_lat' => $lat,
                'approximate_lng' => $lng,
                'published_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) === 500) {
                DB::table('food_listings')->insert($batch);
                $batch = [];
            }
        }

        $this->assertSame(10000, FoodListing::count());

        $start = microtime(true);
        $res = $this->getJson(route('search.index', [
            'lat' => 23.8103,
            'lng' => 90.4125,
            'radius_km' => 10,
        ]))->assertOk();
        $elapsedMs = (microtime(true) - $start) * 1000;

        // NFR-2: Search API <= 2s (2000 ms) with 10K listings
        $this->assertLessThan(2000.0, $elapsedMs, "Search took {$elapsedMs} ms (exceeds NFR-2 2000 ms target)");
        $this->assertLessThanOrEqual(20, count($res->json('data')));
    }
}
