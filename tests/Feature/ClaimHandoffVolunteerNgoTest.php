<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\CollectionOccurrenceStatus;
use App\Enums\CollectionStopStatus;
use App\Enums\DeliveryStatus;
use App\Enums\ListingStatus;
use App\Jobs\MarkUnverifiedHandoffsJob;
use App\Jobs\ReleaseStaleVolunteerPickupsJob;
use App\Jobs\ReleaseTimedOutClaimsJob;
use App\Models\CollectionOccurrence;
use App\Models\FoodListing;
use App\Models\Notification;
use App\Models\User;
use App\Services\ClaimService;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ClaimHandoffVolunteerNgoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ReferenceDataSeeder::class);
    }

    public function test_f07_max_3_active_claims_boundary_and_3_noshows_restriction(): void
    {
        $recipient = User::factory()->recipient()->create();
        $claims = app(ClaimService::class);

        $listings = FoodListing::factory()->count(4)->create(['quantity' => 10, 'available_quantity' => 10]);

        // 3 active claims succeed (boundary = 3)
        for ($i = 0; $i < 3; $i++) {
            $c = $claims->createClaim($recipient, $listings[$i], 2);
            $this->assertSame(ClaimStatus::Confirmed, $c->status);
            $this->assertSame(6, strlen($c->verificationCode->code));
        }

        // 4th active claim fails
        try {
            $claims->createClaim($recipient, $listings[3], 2);
            $this->fail('Expected 4th active claim to fail.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('claim', $e->errors());
        }

        // Advance past pickup deadline -> all 3 claims become no-shows -> 7-day claim restriction triggered
        Carbon::setTestNow(now()->addHours(3));
        app(ReleaseTimedOutClaimsJob::class)->handle($claims);

        $recipient->refresh();
        $this->assertTrue($recipient->isClaimRestricted());
        $this->assertEquals(10.0, (float) $listings[0]->fresh()->available_quantity);
        Carbon::setTestNow();
    }

    public function test_f08_handoff_5_wrong_attempts_locks_code_and_notifies_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $donor = User::factory()->donor()->create();
        $recipient = User::factory()->recipient()->create();
        $listing = FoodListing::factory()->for($donor, 'donor')->create(['quantity' => 4, 'available_quantity' => 4]);

        $service = app(ClaimService::class);
        $claim = $service->createClaim($recipient, $listing, 4);
        $wrongCode = $claim->verificationCode->code === '000000' ? '111111' : '000000';

        // 4 wrong attempts -> still unlocked
        for ($i = 1; $i <= 4; $i++) {
            try {
                $service->verifyDirectPickupCode($claim, $donor, $wrongCode);
            } catch (ValidationException) {
            }
        }
        $this->assertFalse($claim->verificationCode->fresh()->locked);

        // 5th wrong attempt -> locked + admin notified
        try {
            $service->verifyDirectPickupCode($claim, $donor, $wrongCode);
        } catch (ValidationException) {
        }
        $this->assertTrue($claim->verificationCode->fresh()->locked);
        $this->assertTrue(Notification::where('user_id', $admin->id)->where('type', 'handoff.locked')->exists());
    }

    public function test_f08_48h_unverified_handoff_marks_claim_unverified_without_points(): void
    {
        Carbon::setTestNow(now());
        $donor = User::factory()->donor()->create();
        $recipient = User::factory()->recipient()->create();
        $listing = FoodListing::factory()->for($donor, 'donor')->create(['safe_until' => now()->addDays(4)]);
        $claim = app(ClaimService::class)->createClaim($recipient, $listing, 2);

        Carbon::setTestNow(now()->addHours(49));
        app(MarkUnverifiedHandoffsJob::class)->handle(app(ClaimService::class));

        $this->assertSame(ClaimStatus::Unverified, $claim->fresh()->status);
        $this->assertSame(0, $donor->fresh()->total_points);
        Carbon::setTestNow();
    }

    public function test_f13_volunteer_max_2_assignments_two_code_flow_and_1h_timeout(): void
    {
        $donor = User::factory()->donor()->create();
        $recipient = User::factory()->recipient()->create();
        $volunteer = User::factory()->volunteer()->create();
        $service = app(ClaimService::class);

        $l1 = FoodListing::factory()->for($donor, 'donor')->create(['quantity' => 5, 'available_quantity' => 5, 'delivery_welcome' => true, 'published_at' => now()->subMinutes(30)]);
        $l2 = FoodListing::factory()->for($donor, 'donor')->create(['quantity' => 5, 'available_quantity' => 5, 'delivery_welcome' => true]);
        $l3 = FoodListing::factory()->for($donor, 'donor')->create(['quantity' => 5, 'available_quantity' => 5, 'delivery_welcome' => true]);

        $c1 = $service->createClaim($recipient, $l1, 5, true, 'House 10, Gulshan');
        $c2 = $service->createClaim($recipient, $l2, 2, true, 'House 11, Gulshan');
        $c3 = $service->createClaim($recipient, $l3, 2, true, 'House 12, Gulshan');

        $a1 = $service->acceptDeliveryAssignment($c1->deliveryAssignment, $volunteer);
        $a2 = $service->acceptDeliveryAssignment($c2->deliveryAssignment, $volunteer);

        // 3rd simultaneous assignment fails (max 2)
        try {
            $service->acceptDeliveryAssignment($c3->deliveryAssignment, $volunteer);
            $this->fail('Expected max 2 volunteer assignments limit.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('delivery', $e->errors());
        }

        // Complete delivery 1 with Code A (donor) then Code B (volunteer)
        $codeA = $a1->pickupCode->code;
        $codeB = $c1->verificationCode->code;

        $service->verifyVolunteerPickupCode($a1, $donor, $codeA);
        $this->assertSame(DeliveryStatus::PickedUp, $a1->fresh()->status);

        $service->verifyVolunteerDeliveryCode($a1->fresh(), $volunteer, $codeB);
        $this->assertSame(DeliveryStatus::Delivered, $a1->fresh()->status);
        $this->assertSame(ClaimStatus::Fulfilled, $c1->fresh()->status);
        $this->assertSame(ListingStatus::Fulfilled, $l1->fresh()->status);
        $this->assertGreaterThanOrEqual(10, $volunteer->fresh()->total_points);

        // Delivery 2 times out after 1h unpicked -> released back to pending pool
        Carbon::setTestNow(now()->addMinutes(65));
        app(ReleaseStaleVolunteerPickupsJob::class)->handle($service);
        $this->assertSame(DeliveryStatus::Released, $a2->fresh()->status);
        $this->assertDatabaseHas('delivery_assignments', ['claim_id' => $c2->id, 'status' => DeliveryStatus::Pending->value]);
        Carbon::setTestNow();
    }

    public function test_f14_ngo_bulk_collection_route_creation_and_partial_stop_verification(): void
    {
        $ngo = User::factory()->ngo()->create();
        $donor1 = User::factory()->donor()->create(['ngo_opt_in' => true]);
        $donor2 = User::factory()->donor()->create(['ngo_opt_in' => true]);

        $this->actingAs($ngo)->post(route('ngo.store'), [
            'name' => 'Friday Food Bank Run',
            'collection_day' => 5,
            'collection_time' => '18:00',
            'capacity' => 150,
            'start_lat' => 23.8103,
            'start_lng' => 90.4125,
            'donor_ids' => [$donor1->id, $donor2->id],
        ])->assertRedirect(route('ngo.index'));

        $occ = CollectionOccurrence::with('stops.verificationCode')->firstOrFail();
        $this->assertCount(2, $occ->stops);

        // Verify stop 1 only -> occurrence becomes partially_completed
        $stop1 = $occ->stops->first();
        $this->actingAs($ngo)->post(route('ngo.verify_stop', $stop1), [
            'code' => $stop1->verificationCode->code,
            'collected_quantity' => 20,
        ])->assertRedirect();

        $this->assertSame(CollectionStopStatus::Collected, $stop1->fresh()->status);
        $this->assertSame(CollectionOccurrenceStatus::PartiallyCompleted, $occ->fresh()->status);
    }
}
