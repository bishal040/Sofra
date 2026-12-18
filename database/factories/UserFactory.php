<?php

namespace Database\Factories;

use App\Enums\DonorType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'phone' => '+88017'.fake()->numerify('########'),
            'role' => UserRole::Recipient,
            'donor_type' => null,
            'status' => UserStatus::Active,
            'legal_disclaimer_accepted' => true,
            'total_points' => 0,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function donor(DonorType $type = DonorType::Restaurant): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Donor,
            'donor_type' => $type,
            'business_verified' => $type === DonorType::Restaurant,
            'ngo_opt_in' => $type === DonorType::Restaurant,
            'legal_disclaimer_accepted' => true,
        ]);
    }

    public function householdDonor(): static
    {
        return $this->donor(DonorType::Household);
    }

    public function recipient(): static
    {
        return $this->state(fn () => ['role' => UserRole::Recipient, 'donor_type' => null]);
    }

    public function volunteer(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Volunteer,
            'donor_type' => null,
            'onboarding_accepted' => true,
        ]);
    }

    public function ngo(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Ngo,
            'donor_type' => null,
            'organization_name' => fake()->company().' Food Bank',
            'registration_number' => 'NGO-'.fake()->numerify('#####'),
            'organization_verified' => true,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Admin,
            'donor_type' => null,
            'super_admin' => true,
        ]);
    }

    public function suspended(?string $reason = 'Policy violation'): static
    {
        return $this->state(fn () => [
            'status' => UserStatus::Suspended,
            'suspension_reason' => $reason,
            'suspended_until' => now()->addDays(7),
        ]);
    }
}
