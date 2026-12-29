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
            'name' => 'সোফরা অ্যাডমিন',
            'password' => $password,
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
            'super_admin' => true,
            'legal_disclaimer_accepted' => true,
            'level_id' => $bronze?->id,
        ]);

        $dhakaSpots = [
            ['ধানমন্ডি ২৭, ঢাকা', 23.7561, 90.3752],
            ['গুলশান ১ সার্কেল, ঢাকা', 23.7808, 90.4167],
            ['বনানী রোড ১১, ঢাকা', 23.7937, 90.4066],
            ['উত্তরা সেক্টর ৭, ঢাকা', 23.8692, 90.4005],
            ['মিরপুর ১০, ঢাকা', 23.8069, 90.3687],
            ['মোহাম্মদপুর টাউন হল, ঢাকা', 23.7604, 90.3654],
            ['বেইলি রোড, ঢাকা', 23.7418, 90.4106],
            ['মতিঝিল, ঢাকা', 23.7330, 90.4172],
            ['বসুন্ধরা আবাসিক এলাকা, ঢাকা', 23.8151, 90.4255],
            ['ওয়ারী, পুরান ঢাকা', 23.7191, 90.4184],
        ];

        // 5 Restaurant Donors
        $restaurantNames = ['কাচ্চি ভাই কিচেন', 'ঢাকা বেকারি হাউস', 'গ্রিন লিফ ক্যাফে', 'সুলতান ডাইন সারপ্লাস', 'মসলা গার্ডেন বিস্ট্রো'];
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
            Location::firstOrCreate(['user_id' => $u->id, 'label' => 'প্রধান শাখা'], [
                'address' => $dhakaSpots[$idx][0],
                'latitude' => $dhakaSpots[$idx][1],
                'longitude' => $dhakaSpots[$idx][2],
            ]);
            $restaurants->push($u);
        }

        // 10 Household Donors
        $householdNames = [
            'নাদিয়া রহমান (গৃহস্থালি)',
            'তাসনিম আক্তার (ধানমন্ডি)',
            'মাহমুদুল হাসান (গুলশান)',
            'সাবিনা ইয়াসমিন (উত্তরা)',
            'কামরুজ্জামান (মিরপুর)',
            'ফারজানা হক (মোহাম্মদপুর)',
            'আশরাফুল আলম (বেইলি রোড)',
            'শারমিন সুলতানা (বসুন্ধরা)',
            'ইমরান হোসেন (ওয়ারী)',
            'রুমানা পারভীন (বনানী)',
        ];
        $households = collect();
        for ($i = 1; $i <= 10; $i++) {
            $email = $i === 1 ? 'household@sofra.test' : "household{$i}@sofra.test";
            $u = User::updateOrCreate(['email' => $email], [
                'name' => $householdNames[$i - 1],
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
        $recipientNames = [
            'তানভীর আহমেদ', 'রাহিমা খাতুন', 'জাহিদুল ইসলাম', 'সুমাইয়া আক্তার', 'আরিফুল হক',
            'সালমা বেগম', 'মো. রাকিবুল ইসলাম', 'নাজমুল হুদা', 'আফসানা মিমি', 'শফিকুল ইসলাম',
            'রেহানা পারভীন', 'সাইফুল ইসলাম', 'হালিমা খাতুন', 'মিজানুর রহমান', 'তাহমিনা আক্তার',
        ];
        $recipients = collect();
        for ($i = 1; $i <= 15; $i++) {
            $email = $i === 1 ? 'recipient@sofra.test' : "recipient{$i}@sofra.test";
            $u = User::updateOrCreate(['email' => $email], [
                'name' => $recipientNames[$i - 1],
                'password' => $password,
                'role' => UserRole::Recipient,
                'email_verified_at' => now(),
                'level_id' => $bronze?->id,
            ]);
            $recipients->push($u);
        }

        // 5 Volunteers
        $volunteerNames = [
            'রফিকুল ইসলাম (স্বেচ্ছাসেবক)',
            'সাকিব হাসান (স্বেচ্ছাসেবক)',
            'মেহেদী হাসান (স্বেচ্ছাসেবক)',
            'নুসরাত জাহান (স্বেচ্ছাসেবক)',
            'তৌহিদুল ইসলাম (স্বেচ্ছাসেবক)',
        ];
        $volunteers = collect();
        for ($i = 1; $i <= 5; $i++) {
            $email = $i === 1 ? 'volunteer@sofra.test' : "volunteer{$i}@sofra.test";
            $u = User::updateOrCreate(['email' => $email], [
                'name' => $volunteerNames[$i - 1],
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
            'name' => 'ফারহানা করিম',
            'password' => $password,
            'role' => UserRole::Ngo,
            'email_verified_at' => now(),
            'organization_name' => 'ঢাকা হোপ ফুড ব্যাংক',
            'registration_number' => 'NGO-DHAKA-101',
            'organization_verified' => true,
            'level_id' => $bronze?->id,
        ]);
        User::updateOrCreate(['email' => 'ngo2@sofra.test'], [
            'name' => 'কামরুল হাসান',
            'password' => $password,
            'role' => UserRole::Ngo,
            'email_verified_at' => now(),
            'organization_name' => 'বিদ্যানন্দ পার্টনার কিচেন',
            'registration_number' => 'NGO-DHAKA-202',
            'organization_verified' => true,
            'level_id' => $bronze?->id,
        ]);

        // Seed 60 Dhaka listings across categories (100% Bangla demo entries)
        $categories = FoodCategory::all();
        $allergens = AllergenTag::all();
        $dietaryTags = DietaryTag::all();
        $allDonors = $restaurants->merge($households);

        $bnDigits = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        $toBn = fn (int $n): string => str_replace(range('0', '9'), $bnDigits, (string) $n);

        $mealCatalog = [
            ['cat' => 'cooked', 'title' => 'চিকেন বিরিয়ানি বক্স', 'desc' => 'আজকের তাজা রান্না করা বাসমতি চিকেন বিরিয়ানি। স্বাস্থ্যসম্মত ফুড-গ্রেড বক্সে প্যাক করা।'],
            ['cat' => 'cooked', 'title' => 'গরুর তেহারি ও সালাদ', 'desc' => 'পুরান ঢাকার স্বাদে সরিষার তেলে রান্না করা গরুর তেহারি, সংগ্রহের জন্য প্রস্তুত।'],
            ['cat' => 'cooked', 'title' => 'সবজি ভুনা খিচুড়ি ও ডিম', 'desc' => 'মৌসুমি সবজি ও মুগ ডাল দিয়ে রান্না করা গরম ভুনা খিচুড়ি এবং সিদ্ধ ডিম।'],
            ['cat' => 'baked', 'title' => 'বেকারির তাজা পাউরুটি ও বান', 'desc' => 'আজ সকালের বেক করা নরম দুধ পাউরুটি, মিষ্টি বান ও টোস্ট বিস্কুটের প্যাকেট।'],
            ['cat' => 'cooked', 'title' => 'সাদা ভাত ও মুগ ডাল ভুনা', 'desc' => 'ঘরে রান্না করা পরিষ্কার সাদা ভাত, ঘন মুগ ডাল ও আলু ভর্তার পারিবারিক প্যাক।'],
            ['cat' => 'raw', 'title' => 'মৌসুমি আম, কলা ও সবজি ঝুড়ি', 'desc' => 'বাজারের তাজা পাকা আম, সাগর কলা, আলু, পটল ও লাউ — সম্পূর্ণ সতেজ অবস্থায়।'],
            ['cat' => 'packaged', 'title' => 'প্যাকেটজাত বিস্কুট ও শুকনো রেশন', 'desc' => 'সিল করা ড্রাই কেক, এনার্জি বিস্কুট, চিড়া ও খেজুরের প্যাকেট।'],
            ['cat' => 'cooked', 'title' => 'গ্রিল চিকেন ও নান রুটি', 'desc' => 'রেস্তোরাঁর বাড়তি তাজা গ্রিল চিকেন, তন্দুরি নান ও পুদিনা চাটনি।'],
            ['cat' => 'cooked', 'title' => 'সবজি পোলাও ও মুরগির রোস্ট', 'desc' => 'পারিবারিক অনুষ্ঠানের পর অবশিষ্ট সম্পূর্ণ অক্ষত ও গরম পোলাও এবং রোস্ট।'],
            ['cat' => 'high-risk-raw', 'title' => 'তাজা দুধ ও মিষ্টি দইয়ের প্যাক', 'desc' => 'ফ্রিজে সংরক্ষিত খাঁটি পাস্তুরিত দুধ ও বগুড়ার মিষ্টি দই — দ্রুত সংগ্রহ করুন।'],
            ['cat' => 'beverage', 'title' => 'তাজা আমের জুস ও লাচ্ছি', 'desc' => 'ঠান্ডা ও স্বাস্থ্যসম্মত বোতলজাত আমের জুস এবং মিষ্টি লাচ্ছি।'],
            ['cat' => 'baked', 'title' => 'হাতে গড়া আটার রুটি ও কেক', 'desc' => 'লাল আটার নরম রুটি ও বেকারির প্লেইন কেক — সকাল বা রাতের নাস্তার জন্য উপযুক্ত।'],
        ];

        $categoriesBySlug = $categories->keyBy('slug');
        $createdListings = collect();
        for ($i = 0; $i < 60; $i++) {
            $donor = $allDonors[$i % $allDonors->count()];
            $spot = $dhakaSpots[$i % count($dhakaSpots)];
            $meal = $mealCatalog[$i % count($mealCatalog)];
            $cat = $categoriesBySlug[$meal['cat']] ?? $categories->first();
            $lat = round($spot[1] + (mt_rand(-80, 80) / 10000), 6);
            $lng = round($spot[2] + (mt_rand(-80, 80) / 10000), 6);
            $approx = $donor->isHouseholdDonor() ? $geo->offsetCoordinates($lat, $lng) : ['lat' => $lat, 'lng' => $lng];

            $isExpired = $i >= 52;
            $qty = ($i % 4 === 0) ? 12 : (($i % 3) + 4);
            $safeHours = max(6, min(48, (int) $cat->max_safe_hours));

            $listing = FoodListing::create([
                'user_id' => $donor->id,
                'food_category_id' => $cat->id,
                'title' => $meal['title'].' #'.$toBn($i + 1),
                'description' => $meal['desc'].' অবস্থান: '.$spot[0].'।',
                'quantity' => $qty,
                'available_quantity' => $isExpired ? 0 : $qty,
                'fulfilled_quantity' => 0,
                'unit' => $cat->slug === 'raw' ? 'কেজি' : 'প্যাকেট',
                'is_cooked' => $cat->slug === 'cooked',
                'prepared_at' => $isExpired ? now()->subHours(14) : now()->subMinutes(45),
                'safe_until' => $isExpired ? now()->subHours(2) : now()->addHours($safeHours),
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
                'published_at' => now()->subMinutes(40 - ($i % 35)),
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
            $reputation->submitRating($claim->fresh(), $recipient, $listing->donor, $i % 3 === 0 ? 5 : 4, 'গরম ও তাজা খাবার ছিল, অনেক ধন্যবাদ!');
        }

        // Active claim with chat messages (including Bangla conversation)
        $activeClaim = $claimService->createClaim($recipients[0], $createdListings[15], 2);
        Message::create([
            'chat_thread_id' => $activeClaim->chatThread->id,
            'sender_id' => $recipients[0]->id,
            'body' => 'আসসালামু আলাইকুম! আমি রওনা হয়েছি, ১৫ মিনিটের মধ্যে এসে খাবার সংগ্রহ করব।',
            'redacted' => false,
            'sent_at' => now()->subMinutes(10),
        ]);

        // Pending volunteer delivery request for demo
        $claimService->createClaim($recipients[1], $createdListings[16], 2, true, 'বাড়ি ১৪, রোড ৬, ধানমন্ডি, ঢাকা', 23.748, 90.376);

        // One open dispute for Admin Console demo
        $disputedClaim = Claim::where('status', ClaimStatus::Fulfilled->value)->first();
        if ($disputedClaim) {
            Dispute::create([
                'claim_id' => $disputedClaim->id,
                'reporter_id' => $disputedClaim->user_id,
                'respondent_id' => $disputedClaim->listing->user_id,
                'reason_category' => 'wrong_quantity',
                'description' => 'ডেমো অভিযোগ: তালিকায় ৪ প্যাকেট উল্লেখ থাকলেও ২ প্যাকেট পাওয়া গেছে।',
                'status' => DisputeStatus::Open,
                'opened_at' => now()->subHours(2),
            ]);
        }

        // One pending moderation flag for Admin Console demo
        ModerationFlag::create([
            'food_listing_id' => $createdListings[20]->id,
            'rule_triggered' => 'duplicate',
            'details' => 'ডেমো ফ্ল্যাগ: ২ ঘণ্টার মধ্যে একই শিরোনামে একাধিক পোস্ট করা হয়েছে।',
            'severity' => ModerationSeverity::Medium,
            'status' => ModerationFlagStatus::Pending,
        ]);

        // Watch zone for demo recipient
        WatchZone::firstOrCreate(['user_id' => $recipients[0]->id, 'label' => 'ধানমন্ডি বাসা'], [
            'center_lat' => 23.7561,
            'center_lng' => 90.3752,
            'radius_km' => 3.5,
            'active' => true,
        ]);

        // Refresh leaderboard caches so F-12 is immediately populated
        app(GamificationService::class)->refreshAllLeaderboards();
    }
}
