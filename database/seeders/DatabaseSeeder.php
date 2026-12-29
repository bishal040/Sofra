<?php

namespace Database\Seeders;

use App\Enums\ClaimStatus;
use App\Enums\DisputeStatus;
use App\Enums\DonorType;
use App\Enums\ListingStatus;
use App\Enums\ModerationFlagStatus;
use App\Enums\ModerationSeverity;
use App\Enums\UserRole;
use App\Models\AllergenTag;
use App\Models\Claim;
use App\Models\DietaryTag;
use App\Models\Dispute;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Models\Level;
use App\Models\Location;
use App\Models\Message;
use App\Models\ModerationFlag;
use App\Models\User;
use App\Models\WatchZone;
use App\Services\ClaimService;
use App\Services\GamificationService;
use App\Services\GeoService;
use App\Services\ReputationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds complete demo dataset across Dhaka for viva demonstration (§5 Sprint 4):
 * 1 admin, 5 restaurants, 10 households, 15 recipients, 5 volunteers, 2 NGOs,
 * ~60 listings across Dhaka neighborhoods, claims in multiple statuses, ratings,
 * points, badges, disputes, moderation flags, and cached leaderboards.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ReferenceDataSeeder::class);

        $bronze = Level::query()->orderBy('min_points')->first();
        $password = Hash::make('password');
        $geo = app(GeoService::class);

        // 1. Named Demo Accounts (documented in docs/DEMO.md)
        $admin = User::updateOrCreate(['email' => 'admin@sofra.test'], [
            'name' => 'Sofra Admin',
            'password' => $password,
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
            'super_admin' => true,
            'legal_disclaimer_accepted' => true,
            'level_id' => $bronze?->id,
        ]);

        $dhakaSpots = [
            ['Dhanmondi 27, Dhaka', 23.7561, 90.3752],
            ['Gulshan 1 Circle, Dhaka', 23.7808, 90.4167],
            ['Banani Road 11, Dhaka', 23.7937, 90.4066],
            ['Uttara Sector 7, Dhaka', 23.8692, 90.4005],
            ['Mirpur 10, Dhaka', 23.8069, 90.3687],
            ['Mohammadpur Town Hall, Dhaka', 23.7604, 90.3654],
            ['Baily Road, Dhaka', 23.7418, 90.4106],
            ['Motijheel, Dhaka', 23.7330, 90.4172],
            ['Bashundhara R/A, Dhaka', 23.8151, 90.4255],
            ['Wari, Old Dhaka', 23.7191, 90.4184],
        ];

        // 5 Restaurant Donors
        $restaurantNames = ['Kacchi Bhai Kitchen', 'Dhaka Bakery House', 'Green Leaf Cafe', 'Sultan Dine Surplus', 'Spice Garden Bistro'];
        $restaurants = collect();
        foreach ($restaurantNames as $idx => $name) {
            $email = $idx === 0 ? 'restaurant@sofra.test' : 'restaurant'.($idx + 1).'@sofra.test';
            $u = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => $password,
                'role' => UserRole::Donor,
                'donor_type' => DonorType::Restaurant,
                'email_verified_at' => now(),
                'business_verified' => true,
                'ngo_opt_in' => true,
                'legal_disclaimer_accepted' => true,
                'level_id' => $bronze?->id,
            ]);
            Location::firstOrCreate(['user_id' => $u->id, 'label' => 'Main Branch'], [
                'address' => $dhakaSpots[$idx][0],
                'latitude' => $dhakaSpots[$idx][1],
                'longitude' => $dhakaSpots[$idx][2],
            ]);
            $restaurants->push($u);
        }

        // 10 Household Donors
        $households = collect();
        for ($i = 1; $i <= 10; $i++) {
            $email = $i === 1 ? 'household@sofra.test' : "household{$i}@sofra.test";
            $u = User::updateOrCreate(['email' => $email], [
                'name' => $i === 1 ? 'Nadia Rahman (Household)' : "Household Donor {$i}",
                'password' => $password,
                'role' => UserRole::Donor,
                'donor_type' => DonorType::Household,
                'email_verified_at' => now(),
                'legal_disclaimer_accepted' => true,
                'level_id' => $bronze?->id,
            ]);
            $households->push($u);
        }

        // 15 Recipients
        $recipients = collect();
        for ($i = 1; $i <= 15; $i++) {
            $email = $i === 1 ? 'recipient@sofra.test' : "recipient{$i}@sofra.test";
            $u = User::updateOrCreate(['email' => $email], [
                'name' => $i === 1 ? 'Tanvir Ahmed' : "Community Recipient {$i}",
                'password' => $password,
                'role' => UserRole::Recipient,
                'email_verified_at' => now(),
                'level_id' => $bronze?->id,
            ]);
            $recipients->push($u);
        }

        // 5 Volunteers
        $volunteers = collect();
        for ($i = 1; $i <= 5; $i++) {
            $email = $i === 1 ? 'volunteer@sofra.test' : "volunteer{$i}@sofra.test";
            $u = User::updateOrCreate(['email' => $email], [
                'name' => $i === 1 ? 'Rafiqul Islam (Volunteer)' : "Sofra Volunteer {$i}",
                'password' => $password,
                'role' => UserRole::Volunteer,
                'email_verified_at' => now(),
                'onboarding_accepted' => true,
                'level_id' => $bronze?->id,
            ]);
            $volunteers->push($u);
        }

        // 2 NGO Representatives
        $ngo1 = User::updateOrCreate(['email' => 'ngo@sofra.test'], [
            'name' => 'Farhana Karim',
            'password' => $password,
            'role' => UserRole::Ngo,
            'email_verified_at' => now(),
            'organization_name' => 'Dhaka Hope Food Bank',
            'registration_number' => 'NGO-DHAKA-101',
            'organization_verified' => true,
            'level_id' => $bronze?->id,
        ]);
        User::updateOrCreate(['email' => 'ngo2@sofra.test'], [
            'name' => 'Kamrul Hasan',
            'password' => $password,
            'role' => UserRole::Ngo,
            'email_verified_at' => now(),
            'organization_name' => 'Bidyanondo Partner Kitchen',
            'registration_number' => 'NGO-DHAKA-202',
            'organization_verified' => true,
            'level_id' => $bronze?->id,
        ]);

        // Seed 60 Dhaka listings across categories
        $categories = FoodCategory::all();
        $allergens = AllergenTag::all();
        $dietaryTags = DietaryTag::all();
        $allDonors = $restaurants->merge($households);

        $mealTitles = [
            'Chicken Biryani Boxes', 'Fresh Beef Tehari', 'Vegetable Khichuri & Egg',
            'Assorted Bakery Breads & Buns', 'Steamed Rice & Dal Curry', 'Fresh Seasonal Mangoes & Bananas',
            'Packaged Biscuits & Dry Rations', 'Grilled Chicken & Naan', 'Mixed Vegetable Pulao',
            'Fresh Milk & Yogurt Packs', 'Fish Curry & Plain Rice', 'Whole Wheat Roti Packs',
        ];

        $createdListings = collect();
        for ($i = 0; $i < 60; $i++) {
            $donor = $allDonors[$i % $allDonors->count()];
            $spot = $dhakaSpots[$i % count($dhakaSpots)];
            $cat = $categories[$i % $categories->count()];
            $lat = round($spot[1] + (mt_rand(-80, 80) / 10000), 6);
            $lng = round($spot[2] + (mt_rand(-80, 80) / 10000), 6);
            $approx = $donor->isHouseholdDonor() ? $geo->offsetCoordinates($lat, $lng) : ['lat' => $lat, 'lng' => $lng];

            $isExpired = $i >= 52;
            $qty = ($i % 4 === 0) ? 12 : (($i % 3) + 4);

            $listing = FoodListing::create([
                'user_id' => $donor->id,
                'food_category_id' => $cat->id,
                'title' => $mealTitles[$i % count($mealTitles)].' #'.($i + 1),
                'description' => 'Freshly packed surplus food ready for community pickup in '.$spot[0].'.',
                'quantity' => $qty,
                'available_quantity' => $isExpired ? 0 : $qty,
                'fulfilled_quantity' => 0,
                'unit' => $cat->slug === 'raw' ? 'kg' : 'servings',
                'is_cooked' => $cat->slug === 'cooked',
                'prepared_at' => $isExpired ? now()->subHours(14) : now()->subMinutes(45),
                'safe_until' => $isExpired ? now()->subHours(2) : now()->addHours(min(10, (int) $cat->max_safe_hours)),
                'status' => $isExpired ? ListingStatus::Expired : ListingStatus::Active,
                'delivery_welcome' => $i % 2 === 0,
                'disclaimer_accepted' => true,
                'pickup_window_minutes' => 120,
                'partial_claims_allowed' => true,
                'caution' => (bool) $cat->is_high_risk,
                'under_review' => false,
                'address' => $spot[0],
                'lat' => $lat,
                'lng' => $lng,
                'approximate_lat' => $approx['lat'],
                'approximate_lng' => $approx['lng'],
                'published_at' => now()->subMinutes(40),
                'alerts_dispatched_at' => now()->subMinutes(35),
                'expired_at' => $isExpired ? now()->subHours(2) : null,
            ]);

            $listing->dietaryTags()->sync([$dietaryTags->firstWhere('slug', 'halal')->id]);
            if ($i % 5 === 0 && $allergens->isNotEmpty()) {
                $listing->allergenTags()->sync([$allergens[$i % $allergens->count()]->id]);
            }
            $createdListings->push($listing);
        }

        // Seed realistic claims (fulfilled -> triggers points, badges, ratings; confirmed; pending delivery; disputed)
        $claimService = app(ClaimService::class);
        $reputation = app(ReputationService::class);

        for ($i = 0; $i < 10; $i++) {
            $listing = $createdListings[$i];
            $recipient = $recipients[$i % $recipients->count()];
            $claim = $claimService->createClaim($recipient, $listing, min(4, $listing->available_quantity));
            $claimService->verifyDirectPickupCode($claim, $listing->donor, $claim->verificationCode->code);
            $reputation->submitRating($claim->fresh(), $recipient, $listing->donor, $i % 3 === 0 ? 5 : 4, 'Warm and fresh food, thank you!');
        }

        // Active claim with chat messages (including one redacted)
        $activeClaim = $claimService->createClaim($recipients[0], $createdListings[15], 2);
        Message::create([
            'chat_thread_id' => $activeClaim->chatThread->id,
            'sender_id' => $recipients[0]->id,
            'body' => 'Hello! I am on my way and will arrive in 15 minutes.',
            'redacted' => false,
            'sent_at' => now()->subMinutes(10),
        ]);

        // Pending volunteer delivery request for demo
        $claimService->createClaim($recipients[1], $createdListings[16], 2, true, 'House 14, Road 6, Dhanmondi', 23.748, 90.376);

        // One open dispute for Admin Console demo
        $disputedClaim = Claim::where('status', ClaimStatus::Fulfilled->value)->first();
        if ($disputedClaim) {
            Dispute::create([
                'claim_id' => $disputedClaim->id,
                'reporter_id' => $disputedClaim->user_id,
                'respondent_id' => $disputedClaim->listing->user_id,
                'reason_category' => 'wrong_quantity',
                'description' => 'Demo dispute: received 2 portions instead of 4 listed.',
                'status' => DisputeStatus::Open,
                'opened_at' => now()->subHours(2),
            ]);
        }

        // One pending moderation flag for Admin Console demo
        ModerationFlag::create([
            'food_listing_id' => $createdListings[20]->id,
            'rule_triggered' => 'duplicate',
            'details' => 'Demo flag: similar title posted within 2 hours.',
            'severity' => ModerationSeverity::Medium,
            'status' => ModerationFlagStatus::Pending,
        ]);

        // Watch zone for demo recipient
        WatchZone::firstOrCreate(['user_id' => $recipients[0]->id, 'label' => 'Dhanmondi Home'], [
            'center_lat' => 23.7561,
            'center_lng' => 90.3752,
            'radius_km' => 3.5,
            'active' => true,
        ]);

        // Refresh leaderboard caches so F-12 is immediately populated
        app(GamificationService::class)->refreshAllLeaderboards();
    }
}
