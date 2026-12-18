<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\IncidentStatus;
use App\Enums\ListingStatus;
use App\Enums\ModerationFlagStatus;
use App\Enums\OccurrenceStatus;
use App\Enums\UserStatus;
use App\Jobs\ArchiveOldListingsJob;
use App\Jobs\ExpireListingsJob;
use App\Jobs\GenerateRecurringListingsJob;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Models\ModerationFlag;
use App\Models\User;
use App\Services\ClaimService;
use App\Services\FoodSafetyService;
use App\Services\ListingService;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ListingLifecycleAndSafetyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ReferenceDataSeeder::class);
    }

    public function test_f01_cooked_food_12h_boundary_and_household_disclaimer(): void
    {
        $household = User::factory()->householdDonor()->create();
        $cooked = FoodCategory::where('slug', 'cooked')->firstOrFail();
        $prepared = now()->subMinutes(10);

        // Invalid: household + cooked without disclaimer
        $this->actingAs($household)->post('/listings', [
            'title' => 'Homemade Khichuri',
            'food_category_id' => $cooked->id,
            'quantity' => 5,
            'unit' => 'servings',
            'is_cooked' => true,
            'prepared_at' => $prepared->toDateTimeString(),
            'safe_until' => $prepared->copy()->addHours(12)->toDateTimeString(),
            'address' => 'Dhanmondi, Dhaka',
            'lat' => 23.7461,
            'lng' => 90.3742,
            'disclaimer_accepted' => false,
        ])->assertSessionHasErrors('disclaimer_accepted');

        // Boundary invalid: 12h 1m exceeds cooked max
        $this->actingAs($household)->post('/listings', [
            'title' => 'Homemade Khichuri',
            'food_category_id' => $cooked->id,
            'quantity' => 5,
            'unit' => 'servings',
            'is_cooked' => true,
            'prepared_at' => $prepared->toDateTimeString(),
            'safe_until' => $prepared->copy()->addHours(12)->addMinute()->toDateTimeString(),
            'address' => 'Dhanmondi, Dhaka',
            'lat' => 23.7461,
            'lng' => 90.3742,
            'disclaimer_accepted' => true,
        ])->assertSessionHasErrors('safe_until');

        // Boundary valid: exactly 12h with disclaimer
        $this->actingAs($household)->post('/listings', [
            'title' => 'Homemade Khichuri',
            'food_category_id' => $cooked->id,
            'quantity' => 5,
            'unit' => 'servings',
            'is_cooked' => true,
            'prepared_at' => $prepared->toDateTimeString(),
            'safe_until' => $prepared->copy()->addHours(12)->toDateTimeString(),
            'address' => 'Dhanmondi, Dhaka',
            'lat' => 23.7461,
            'lng' => 90.3742,
            'disclaimer_accepted' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('food_listings', [
            'title' => 'Homemade Khichuri',
            'status' => ListingStatus::Active->value,
        ]);
    }

    public function test_f02_expiry_job_releases_claims_and_archive_job_logs_old_listings(): void
    {
        Carbon::setTestNow(now());
        $donor = User::factory()->donor()->create();
        $recipient = User::factory()->recipient()->create();
        $listing = FoodListing::factory()->for($donor, 'donor')->create([
            'safe_until' => now()->addHour(),
        ]);

        $claim = app(ClaimService::class)->createClaim($recipient, $listing, 2);

        // Advance past safe_until and run ExpireListingsJob
        Carbon::setTestNow(now()->addHours(2));
        app(ExpireListingsJob::class)->handle(app(ListingService::class));

        $this->assertSame(ListingStatus::Expired, $listing->fresh()->status);
        $this->assertSame(ClaimStatus::Released, $claim->fresh()->status);

        // Advance 31 days and run ArchiveOldListingsJob
        Carbon::setTestNow(now()->addDays(31));
        app(ArchiveOldListingsJob::class)->handle(app(ListingService::class));

        $this->assertSame(ListingStatus::Archived, $listing->fresh()->status);
        $this->assertDatabaseHas('archive_logs', [
            'food_listing_id' => $listing->id,
            'previous_status' => ListingStatus::Expired->value,
        ]);
        Carbon::setTestNow();
    }

    public function test_f03_recurring_schedule_auto_publishes_after_30_min_without_response(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 19:00:00')); // Monday (ISO 1)
        $donor = User::factory()->donor()->create();
        $cooked = FoodCategory::where('slug', 'cooked')->firstOrFail();

        $schedule = app(ListingService::class)->createRecurringSchedule($donor, [
            'title' => 'Evening Surplus Biryani',
            'food_category_id' => $cooked->id,
            'quantity' => 12,
            'unit' => 'servings',
            'is_cooked' => true,
            'address' => 'Banani, Dhaka',
            'lat' => 23.7937,
            'lng' => 90.4066,
            'recurrence_days' => [1],
            'auto_post_time' => '19:00',
            'safe_duration_hours' => 6,
        ]);

        // At 19:00 -> creates awaiting_response occurrence
        app(GenerateRecurringListingsJob::class)->handle(app(ListingService::class));
        $occ = $schedule->occurrences()->firstOrFail();
        $this->assertSame(OccurrenceStatus::AwaitingResponse, $occ->status);
        $this->assertNull($occ->food_listing_id);

        // At 19:31 -> no donor response in 30 min => auto-publishes listing
        Carbon::setTestNow(Carbon::parse('2026-12-14 19:31:00'));
        app(GenerateRecurringListingsJob::class)->handle(app(ListingService::class));

        $occ->refresh();
        $this->assertSame(OccurrenceStatus::AutoPublished, $occ->status);
        $this->assertNotNull($occ->food_listing_id);
        Carbon::setTestNow();
    }

    public function test_f16_two_confirmed_incidents_in_90_days_auto_suspend_donor_and_cancel_listings(): void
    {
        $donor = User::factory()->donor()->create();
        $reporter = User::factory()->recipient()->create();
        $admin = User::factory()->admin()->create();
        $listing1 = FoodListing::factory()->for($donor, 'donor')->create();
        $listing2 = FoodListing::factory()->for($donor, 'donor')->create();

        $safety = app(FoodSafetyService::class);
        $inc1 = $safety->submitIncident($listing1, $reporter, 'spoiled', 'Food smelled sour on arrival.');
        $inc2 = $safety->submitIncident($listing2, $reporter, 'improper_storage', 'Left unrefrigerated for hours.');

        $safety->reviewIncident($inc1, $admin, true, 'Confirmed #1');
        $this->assertSame(UserStatus::Active, $donor->fresh()->status);

        $safety->reviewIncident($inc2, $admin, true, 'Confirmed #2');
        $this->assertSame(IncidentStatus::Confirmed, $inc2->fresh()->status);
        $this->assertSame(UserStatus::Suspended, $donor->fresh()->status);
        $this->assertSame(ListingStatus::Removed, $listing1->fresh()->status);
        $this->assertSame(ListingStatus::Removed, $listing2->fresh()->status);
    }

    public function test_f17_automated_moderation_flags_blacklisted_keyword_and_household_impossible_quantity(): void
    {
        $household = User::factory()->householdDonor()->create();
        $admin = User::factory()->admin()->create();
        $raw = FoodCategory::where('slug', 'raw')->firstOrFail();

        $listing = app(ListingService::class)->createListing($household, [
            'title' => 'Fresh Mangoes FOR SALE cheap',
            'food_category_id' => $raw->id,
            'quantity' => 80, // > 50 household threshold
            'unit' => 'kg',
            'is_cooked' => false,
            'prepared_at' => now()->subHour(),
            'safe_until' => now()->addHours(24),
            'address' => 'Mirpur, Dhaka',
            'lat' => 23.8223,
            'lng' => 90.3654,
            'disclaimer_accepted' => true,
        ]);

        $this->assertTrue($listing->under_review);
        $rulesTriggered = $listing->moderationFlags->pluck('rule_triggered')->all();
        $this->assertContains('keyword', $rulesTriggered);
        $this->assertContains('quantity', $rulesTriggered);

        // Admin removes listing + issues strike
        $flag = ModerationFlag::where('food_listing_id', $listing->id)->firstOrFail();
        $this->actingAs($admin)->post(route('admin.flags.review', $flag), [
            'decision' => 'remove_strike',
            'notes' => 'Commercial sale prohibited.',
        ])->assertRedirect();

        $this->assertSame(ModerationFlagStatus::Removed, $flag->fresh()->status);
        $this->assertSame(ListingStatus::Removed, $listing->fresh()->status);
        $this->assertDatabaseHas('strikes', ['user_id' => $household->id]);
    }
}
