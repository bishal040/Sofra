<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ReferenceDataSeeder::class);
    }

    public function test_donor_registration_requires_safety_disclaimer_f16(): void
    {
        $fail = $this->post('/register', [
            'name' => 'Home Cook',
            'email' => 'cook@sofra.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'donor',
            'donor_type' => 'household',
        ]);
        $fail->assertSessionHasErrors('legal_disclaimer_accepted');

        $ok = $this->post('/register', [
            'name' => 'Home Cook',
            'email' => 'cook@sofra.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'donor',
            'donor_type' => 'household',
            'legal_disclaimer_accepted' => '1',
        ]);
        $ok->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', [
            'email' => 'cook@sofra.test',
            'role' => UserRole::Donor->value,
            'legal_disclaimer_accepted' => true,
        ]);
    }

    public function test_rbac_returns_403_across_every_role_boundary_nfr8(): void
    {
        $donor = User::factory()->donor()->create();
        $recipient = User::factory()->recipient()->create();
        $volunteer = User::factory()->volunteer()->create();
        $ngo = User::factory()->ngo()->create();

        // Recipient cannot access donor, volunteer, NGO, or admin routes
        $this->actingAs($recipient)->get('/listings/create')->assertStatus(403);
        $this->actingAs($recipient)->get('/volunteer/deliveries')->assertStatus(403);
        $this->actingAs($recipient)->get('/ngo/collections')->assertStatus(403);
        $this->actingAs($recipient)->get('/admin/console')->assertStatus(403);
        $this->actingAs($recipient)->get('/admin/analytics')->assertStatus(403);

        // Donor cannot access recipient dietary, NGO routes, or admin console
        $this->actingAs($donor)->get('/dietary')->assertStatus(403);
        $this->actingAs($donor)->get('/ngo/collections')->assertStatus(403);
        $this->actingAs($donor)->get('/admin/console')->assertStatus(403);

        // Volunteer & NGO cannot access admin console
        $this->actingAs($volunteer)->get('/admin/console')->assertStatus(403);
        $this->actingAs($ngo)->get('/admin/console')->assertStatus(403);
    }

    public function test_suspended_user_is_blocked_and_logged_out(): void
    {
        $suspended = User::factory()->recipient()->suspended('Policy breach')->create();

        $response = $this->actingAs($suspended)->get('/dashboard');
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
