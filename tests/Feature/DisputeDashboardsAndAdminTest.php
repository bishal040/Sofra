<?php

namespace Tests\Feature;

use App\Enums\DisputeConsequence;
use App\Enums\DisputeResolution;
use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\FoodListing;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ClaimService;
use App\Services\DisputeService;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisputeDashboardsAndAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ReferenceDataSeeder::class);
    }

    public function test_f09_three_lost_disputes_in_90_days_auto_suspends_user(): void
    {
        $admin = User::factory()->admin()->create();
        $donor = User::factory()->donor()->create();
        $recipient = User::factory()->recipient()->create();
        $claims = app(ClaimService::class);
        $disputes = app(DisputeService::class);

        for ($i = 1; $i <= 3; $i++) {
            $listing = FoodListing::factory()->for($donor, 'donor')->create(['published_at' => now()->subMinutes(20)]);
            $claim = $claims->createClaim($recipient, $listing, 2);
            $claims->verifyDirectPickupCode($claim, $donor, $claim->verificationCode->code);

            $d = $disputes->openDispute($claim->fresh(), $recipient, 'wrong_quantity', "Only received half on order #{$i}.");
            $disputes->resolveDispute($d, $admin, DisputeResolution::FavorReporter, DisputeConsequence::Strike, "Confirmed shortage #{$i}");
        }

        // Donor lost 3 disputes in 90 days => auto-suspended
        $this->assertSame(UserStatus::Suspended, $donor->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action_type' => 'user.auto_suspended_disputes']);
    }

    public function test_f20_donor_impact_dashboard_renders_and_caches(): void
    {
        $donor = User::factory()->donor()->create();
        $recipient = User::factory()->recipient()->create();
        $listing = FoodListing::factory()->for($donor, 'donor')->create(['unit' => 'kg', 'quantity' => 10, 'available_quantity' => 10, 'published_at' => now()->subMinutes(30)]);

        $claims = app(ClaimService::class);
        $claim = $claims->createClaim($recipient, $listing, 10);
        $claims->verifyDirectPickupCode($claim, $donor, $claim->verificationCode->code);

        $this->actingAs($donor)->get(route('dashboard.impact'))
            ->assertOk()
            ->assertSee('10 কেজি')
            ->assertSee('25 কেজি'); // 10 kg * 2.5 CO2e

        $this->assertDatabaseHas('dashboard_caches', ['user_id' => $donor->id, 'key' => 'donor_impact']);
    }

    public function test_f21_admin_analytics_and_csv_export(): void
    {
        $admin = User::factory()->admin()->create();
        FoodListing::factory()->count(3)->create();

        $this->actingAs($admin)->get(route('admin.analytics'))->assertOk()->assertSee('প্ল্যাটফর্ম বিশ্লেষণ ড্যাশবোর্ড');

        $csv = $this->actingAs($admin)->get(route('admin.analytics.export'));
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('content-type'));
    }

    public function test_f23_admin_console_config_update_and_audit_log(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->recipient()->create();

        $this->actingAs($admin)->get(route('admin.console'))->assertOk();

        // Update ranking weight in DB without code deploy
        $this->actingAs($admin)->post(route('admin.config.update'), [
            'settings' => [
                'ranking.weight_proximity' => '0.50',
            ],
        ])->assertRedirect();

        $this->assertEquals(0.50, SystemSetting::getValue('ranking.weight_proximity'));

        // Suspend user with reason -> logged in AuditLog
        $this->actingAs($admin)->post(route('admin.users.action', $target), [
            'action' => 'suspend',
            'days' => 5,
            'reason' => 'Repeated spam reports',
        ])->assertRedirect();

        $this->assertSame(UserStatus::Suspended, $target->fresh()->status);
        $this->assertTrue(AuditLog::where('admin_id', $admin->id)->where('action_type', 'user.suspend')->exists());
    }
}
