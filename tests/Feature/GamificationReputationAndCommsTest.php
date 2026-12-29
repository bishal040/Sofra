<?php

namespace Tests\Feature;

use App\Enums\DeliveryState;
use App\Enums\PointStatus;
use App\Jobs\SendDigestJob;
use App\Models\AbuseFlag;
use App\Models\FoodListing;
use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Services\ClaimService;
use App\Services\GamificationService;
use App\Services\NotificationEngine;
use App\Services\ReputationService;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GamificationReputationAndCommsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ReferenceDataSeeder::class);
    }

    public function test_f10_and_f11_14_vs_15_min_listing_age_boundary_withholds_then_awards_and_grants_badge(): void
    {
        $donor = User::factory()->donor()->create();
        $recipient = User::factory()->recipient()->create();
        $claims = app(ClaimService::class);

        // Boundary 1: listing active only 14 minutes -> points WITHHELD + AbuseFlag created
        $youngListing = FoodListing::factory()->for($donor, 'donor')->create([
            'quantity' => 5,
            'available_quantity' => 5,
            'published_at' => now()->subMinutes(14),
        ]);
        $c1 = $claims->createClaim($recipient, $youngListing, 5);
        $claims->verifyDirectPickupCode($c1, $donor, $c1->verificationCode->code);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $donor->id,
            'claim_id' => $c1->id,
            'status' => PointStatus::Withheld->value,
        ]);
        $this->assertSame(1, AbuseFlag::where('user_id', $donor->id)->count());
        $this->assertSame(0, $donor->fresh()->total_points);

        // Boundary 2: listing active 15 minutes -> standard (10) + weekly_first (5) = 15 pts awarded + First Donation badge
        $validListing = FoodListing::factory()->for($donor, 'donor')->create([
            'quantity' => 5,
            'available_quantity' => 5,
            'published_at' => now()->subMinutes(15),
        ]);
        $c2 = $claims->createClaim($recipient, $validListing, 5);
        $claims->verifyDirectPickupCode($c2, $donor, $c2->verificationCode->code);

        $this->assertSame(15, $donor->fresh()->total_points);
        $this->assertTrue($donor->fresh()->badges()->where('slug', 'first-donation')->exists());

        // F-12: Leaderboard shows donor & respects anonymous alias
        $donor->forceFill(['anonymous_leaderboard' => true, 'anonymous_alias' => 'KindChef'])->save();
        $board = app(GamificationService::class)->getLeaderboard('all', 'all', $donor);
        $this->assertSame('KindChef', $board['entries'][0]['display_name']);
    }

    public function test_f15_mutual_rating_window_and_low_reputation_flag(): void
    {
        $admin = User::factory()->admin()->create();
        $donor = User::factory()->donor()->create();
        $recipient = User::factory()->recipient()->create();
        $claims = app(ClaimService::class);
        $rep = app(ReputationService::class);

        $listing = FoodListing::factory()->for($donor, 'donor')->create(['published_at' => now()->subMinutes(30)]);
        $claim = $claims->createClaim($recipient, $listing, 2);
        $claims->verifyDirectPickupCode($claim, $donor, $claim->verificationCode->code);

        // Rating of 2 stars => score < 2.5 => reputation flagged & admin notified
        $rep->submitRating($claim->fresh(), $recipient, $donor, 2, 'Food was cold.');
        $this->assertEquals(2.0, $donor->fresh()->reputation_score);
        $this->assertTrue($donor->reputationRecord->flagged);
        $this->assertTrue(Notification::where('user_id', $admin->id)->exists());

        // Duplicate rating by same rater rejected
        $this->expectException(ValidationException::class);
        $rep->submitRating($claim->fresh(), $recipient, $donor, 5);
    }

    public function test_f18_quiet_hours_queues_digest_for_morning_flush(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-14 23:30:00'));

        $user = User::factory()->recipient()->create();
        NotificationPreference::create([
            'user_id' => $user->id,
            'event_category' => 'alerts',
            'email_enabled' => true,
            'sms_enabled' => false,
            'quiet_start' => '22:00:00',
            'quiet_end' => '07:00:00',
        ]);

        $notif = app(NotificationEngine::class)->send($user, 'proximity.batch', [
            'count' => 2,
            'zone' => 'Home',
            'titles' => 'Biryani, Bread',
        ]);

        $this->assertSame(DeliveryState::QueuedDigest, $notif->delivery_state);
        Mail::assertNothingSent();

        // At 07:00 SendDigestJob flushes the queued digest
        Carbon::setTestNow(Carbon::parse('2026-12-15 07:00:00'));
        app(SendDigestJob::class, ['mode' => 'morning'])->handle(app(NotificationEngine::class));

        $this->assertSame(DeliveryState::Sent, $notif->fresh()->delivery_state);
        Mail::assertSentCount(1);
        Carbon::setTestNow();
    }

    public function test_f19_chat_redacts_contact_info_and_becomes_readonly_after_handoff(): void
    {
        $donor = User::factory()->donor()->create();
        $recipient = User::factory()->recipient()->create();
        $listing = FoodListing::factory()->for($donor, 'donor')->create(['published_at' => now()->subMinutes(20)]);

        $claims = app(ClaimService::class);
        $claim = $claims->createClaim($recipient, $listing, 2);
        $thread = $claim->chatThread;

        $res = $this->actingAs($recipient)->postJson(route('messages.store', $thread), [
            'body' => 'Reach me at 01711223344 or bob@mail.com',
        ])->assertCreated()->json();

        $this->assertTrue($res['redacted']);
        $this->assertStringNotContainsString('01711223344', $res['body']);
        $this->assertStringNotContainsString('bob@mail.com', $res['body']);
        $this->assertStringContainsString('[Contact info hidden]', $res['body']);

        // Complete handoff -> thread becomes read-only
        $claims->verifyDirectPickupCode($claim, $donor, $claim->verificationCode->code);
        $this->assertTrue($thread->fresh()->read_only);

        $this->actingAs($recipient)->postJson(route('messages.store', $thread), [
            'body' => 'Thanks again!',
        ])->assertStatus(422);
    }
}
