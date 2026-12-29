<?php

namespace Database\Seeders;

use App\Enums\ModerationSeverity;
use App\Enums\NotificationUrgency;
use App\Models\AllergenTag;
use App\Models\Badge;
use App\Models\DietaryTag;
use App\Models\FoodCategory;
use App\Models\FoodSafetyRule;
use App\Models\Level;
use App\Models\ModerationRule;
use App\Models\NotificationTemplate;
use App\Models\PointRule;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

/**
 * Seeds all reference/config tables so nothing is hard-coded (F-01, F-10, F-11, F-16, F-17, F-18, F-22, F-23).
 */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        // F-01 Food categories
        $categories = [
            ['name' => 'রান্না করা খাবার', 'slug' => 'cooked', 'max_safe_hours' => 12, 'is_high_risk' => false],
            ['name' => 'তাজা শাকসবজি ও ফল', 'slug' => 'raw', 'max_safe_hours' => 48, 'is_high_risk' => false],
            ['name' => 'কাঁচা মাছ ও দুগ্ধজাত', 'slug' => 'high-risk-raw', 'max_safe_hours' => 6, 'is_high_risk' => true],
            ['name' => 'প্যাকেটজাত ও শুকনো খাবার', 'slug' => 'packaged', 'max_safe_hours' => 168, 'is_high_risk' => false],
            ['name' => 'বেকারি ও রুটি-বান', 'slug' => 'baked', 'max_safe_hours' => 48, 'is_high_risk' => false],
            ['name' => 'পানীয় ও জুস', 'slug' => 'beverage', 'max_safe_hours' => 24, 'is_high_risk' => false],
        ];
        foreach ($categories as $cat) {
            FoodCategory::updateOrCreate(['slug' => $cat['slug']], $cat);
        }

        // F-22 Nine FDA major allergens
        $allergens = [
            ['name' => 'দুধ ও দুগ্ধজাত', 'fda_code' => 'MILK'],
            ['name' => 'ডিম', 'fda_code' => 'EGG'],
            ['name' => 'মাছ', 'fda_code' => 'FISH'],
            ['name' => 'চিংড়ি ও শেলফিশ', 'fda_code' => 'SHELLFISH'],
            ['name' => 'কাঠবাদাম ও বাদাম', 'fda_code' => 'TREE_NUTS'],
            ['name' => 'চিনাবাদাম', 'fda_code' => 'PEANUTS'],
            ['name' => 'গম ও গ্লুটেন', 'fda_code' => 'WHEAT'],
            ['name' => 'সয়াবিন', 'fda_code' => 'SOY'],
            ['name' => 'তিল', 'fda_code' => 'SESAME'],
        ];
        foreach ($allergens as $a) {
            AllergenTag::updateOrCreate(['fda_code' => $a['fda_code']], $a);
        }

        // F-22 Dietary tags
        foreach ([
            ['name' => 'হালাল', 'slug' => 'halal'],
            ['name' => 'নিরামিষ', 'slug' => 'vegetarian'],
            ['name' => 'ভেগান', 'slug' => 'vegan'],
            ['name' => 'গ্লুটেন-মুক্ত', 'slug' => 'gluten-free'],
            ['name' => 'দুগ্ধ-মুক্ত', 'slug' => 'dairy-free'],
            ['name' => 'বাদাম-মুক্ত', 'slug' => 'nut-free'],
        ] as $tag) {
            DietaryTag::updateOrCreate(['slug' => $tag['slug']], $tag);
        }

        // F-11 Levels (Bronze 0-99, Silver 100-499, Gold 500-1499, Platinum 1500-4999, Diamond 5000+)
        foreach ([
            ['name' => 'ব্রোঞ্জ', 'min_points' => 0, 'max_points' => 99, 'badge_icon' => '🥉'],
            ['name' => 'সিলভার', 'min_points' => 100, 'max_points' => 499, 'badge_icon' => '🥈'],
            ['name' => 'গোল্ড', 'min_points' => 500, 'max_points' => 1499, 'badge_icon' => '🥇'],
            ['name' => 'প্ল্যাটিনাম', 'min_points' => 1500, 'max_points' => 4999, 'badge_icon' => '💎'],
            ['name' => 'ডায়মন্ড', 'min_points' => 5000, 'max_points' => null, 'badge_icon' => '👑'],
        ] as $lvl) {
            Level::updateOrCreate(['min_points' => $lvl['min_points']], $lvl);
        }

        // F-10 Point rules
        foreach ([
            ['action_key' => 'standard_fulfillment', 'name' => 'Standard Fulfillment', 'points' => 10, 'daily_limit' => 100, 'validation_description' => 'Awarded when a claimed listing is verified as handed off.', 'active' => true],
            ['action_key' => 'large_quantity_fulfillment', 'name' => 'Large Quantity Bonus (>=10)', 'points' => 15, 'daily_limit' => 150, 'validation_description' => 'Awarded instead of standard when fulfilled quantity >= 10.', 'active' => true],
            ['action_key' => 'streak_7_days', 'name' => '7-Day Donation Streak', 'points' => 25, 'daily_limit' => 25, 'validation_description' => 'Bonus for donating 7 consecutive days.', 'active' => true],
            ['action_key' => 'weekly_first_donation', 'name' => 'First Donation of the Week', 'points' => 5, 'daily_limit' => 5, 'validation_description' => 'Bonus for first fulfilled donation in the ISO week.', 'active' => true],
            ['action_key' => 'volunteer_delivery', 'name' => 'Volunteer Delivery Completed', 'points' => 10, 'daily_limit' => 80, 'validation_description' => 'Awarded to a volunteer upon Code B drop-off confirmation.', 'active' => true],
            ['action_key' => 'high_rating_bonus', 'name' => 'High Donor Rating (>=4.5)', 'points' => 5, 'daily_limit' => 25, 'validation_description' => 'Bonus when donor receives a rating >= 4.5 (i.e. 5 stars) or maintains >=4.5 average.', 'active' => true],
        ] as $rule) {
            PointRule::updateOrCreate(['action_key' => $rule['action_key']], $rule);
        }

        // F-11 Milestone badges
        foreach ([
            ['name' => 'প্রথম অনুদান', 'slug' => 'first-donation', 'description' => 'আপনার প্রথম খাদ্য অনুদান সফলভাবে সম্পন্ন হয়েছে।', 'icon' => '🌱', 'criteria_type' => 'donation_count', 'criteria_value' => 1, 'category' => 'donor'],
            ['name' => '১০টি অনুদান', 'slug' => '10-donations', 'description' => 'মোট ১০টি খাদ্য অনুদান সফলভাবে হস্তান্তর করেছেন।', 'icon' => '🍽️', 'criteria_type' => 'donation_count', 'criteria_value' => 10, 'category' => 'donor'],
            ['name' => '৫০ বেলা খাবার', 'slug' => '50-meals', 'description' => 'কমিউনিটির সাথে অন্তত ৫০ জনের খাবার ভাগ করে নিয়েছেন।', 'icon' => '🤝', 'criteria_type' => 'meals_shared', 'criteria_value' => 50, 'category' => 'donor'],
            ['name' => '২০০ বেলা খাবার', 'slug' => '200-meals', 'description' => 'অন্তত ২০০ জনের খাবার মানুষের কাছে পৌঁছে দিয়েছেন।', 'icon' => '🌟', 'criteria_type' => 'meals_shared', 'criteria_value' => 200, 'category' => 'donor'],
            ['name' => '৭ দিনের ধারাবাহিকতা', 'slug' => '7-day-streak', 'description' => 'টানা ৭ দিন খাবার অনুদান দিয়েছেন।', 'icon' => '🔥', 'criteria_type' => 'streak_days', 'criteria_value' => 7, 'category' => 'donor'],
            ['name' => '৩০ দিনের ধারাবাহিকতা', 'slug' => '30-day-streak', 'description' => 'টানা ৩০ দিন খাবার অনুদান দিয়েছেন।', 'icon' => '🏆', 'criteria_type' => 'streak_days', 'criteria_value' => 30, 'category' => 'donor'],
            ['name' => 'প্রথম ডেলিভারি', 'slug' => 'first-delivery', 'description' => 'স্বেচ্ছাসেবক হিসেবে প্রথম খাবার পৌঁছে দিয়েছেন।', 'icon' => '🚴', 'criteria_type' => 'deliveries', 'criteria_value' => 1, 'category' => 'volunteer'],
            ['name' => 'কমিউনিটি কুরিয়ার', 'slug' => '10-deliveries', 'description' => 'মোট ১০টি স্বেচ্ছাসেবক ডেলিভারি সম্পন্ন করেছেন।', 'icon' => '🚀', 'criteria_type' => 'deliveries', 'criteria_value' => 10, 'category' => 'volunteer'],
        ] as $badge) {
            Badge::updateOrCreate(['slug' => $badge['slug']], $badge);
        }

        // F-16 Food safety rules
        $highRiskCat = FoodCategory::where('slug', 'high-risk-raw')->first();
        $cookedCat = FoodCategory::where('slug', 'cooked')->first();
        if ($highRiskCat) {
            FoodSafetyRule::updateOrCreate(
                ['food_category_id' => $highRiskCat->id, 'donor_type' => null],
                ['high_risk' => true, 'max_safe_hours' => 6, 'required_disclosure' => 'preparation_conditions', 'description' => 'Raw seafood and dairy must be refrigerated and consumed within 6 hours.', 'active' => true]
            );
        }
        if ($cookedCat) {
            FoodSafetyRule::updateOrCreate(
                ['food_category_id' => $cookedCat->id, 'donor_type' => 'household'],
                ['high_risk' => false, 'max_safe_hours' => 12, 'required_disclosure' => 'disclaimer', 'description' => 'Household cooked food requires safety disclaimer and <= 12 h window.', 'active' => true]
            );
        }

        // F-17 Automated moderation rules
        foreach ([
            ['rule_type' => 'duplicate', 'threshold' => 1, 'window_minutes' => 120, 'keyword' => null, 'severity' => ModerationSeverity::Medium, 'active' => true],
            ['rule_type' => 'velocity', 'threshold' => 5, 'window_minutes' => 60, 'keyword' => null, 'severity' => ModerationSeverity::High, 'active' => true],
            ['rule_type' => 'quantity', 'threshold' => 50, 'window_minutes' => null, 'keyword' => null, 'severity' => ModerationSeverity::High, 'active' => true],
            ['rule_type' => 'keyword', 'threshold' => null, 'window_minutes' => null, 'keyword' => 'for sale', 'severity' => ModerationSeverity::Critical, 'active' => true],
            ['rule_type' => 'keyword', 'threshold' => null, 'window_minutes' => null, 'keyword' => 'cash only', 'severity' => ModerationSeverity::Critical, 'active' => true],
            ['rule_type' => 'keyword', 'threshold' => null, 'window_minutes' => null, 'keyword' => 'expired yesterday', 'severity' => ModerationSeverity::High, 'active' => true],
        ] as $mRule) {
            ModerationRule::firstOrCreate(
                ['rule_type' => $mRule['rule_type'], 'keyword' => $mRule['keyword']],
                $mRule
            );
        }

        // F-18 Notification templates
        foreach ([
            ['event_type' => 'claim.created', 'event_category' => 'claims', 'urgency' => NotificationUrgency::High, 'title_template' => 'Your listing was claimed', 'body_template' => ':claimant claimed :quantity :unit of ":title".', 'email_default' => true, 'sms_default' => false],
            ['event_type' => 'claim.confirmed', 'event_category' => 'claims', 'urgency' => NotificationUrgency::High, 'title_template' => 'Claim confirmed — Pickup code ready', 'body_template' => 'Your claim for ":title" is confirmed. Verification code: :code. Pickup by :deadline.', 'email_default' => true, 'sms_default' => false],
            ['event_type' => 'claim.released', 'event_category' => 'claims', 'urgency' => NotificationUrgency::Normal, 'title_template' => 'Claim released', 'body_template' => 'Claim on ":title" was released (:reason).', 'email_default' => true, 'sms_default' => false],
            ['event_type' => 'handoff.verified', 'event_category' => 'claims', 'urgency' => NotificationUrgency::Normal, 'title_template' => 'Handoff verified!', 'body_template' => 'Handoff for ":title" is complete. Please leave a rating within 72 hours.', 'email_default' => true, 'sms_default' => false],
            ['event_type' => 'handoff.locked', 'event_category' => 'safety', 'urgency' => NotificationUrgency::High, 'title_template' => 'Verification code locked (5 failed attempts)', 'body_template' => 'Code on Claim #:claim_id was locked after 5 failed attempts and requires admin attention.', 'email_default' => true, 'sms_default' => false],
            ['event_type' => 'listing.expired', 'event_category' => 'listings', 'urgency' => NotificationUrgency::Low, 'title_template' => 'Listing expired', 'body_template' => 'Your listing ":title" reached its safe-until time and has expired.', 'email_default' => true, 'sms_default' => false],
            ['event_type' => 'proximity.batch', 'event_category' => 'alerts', 'urgency' => NotificationUrgency::Normal, 'title_template' => 'New food near your watch zone', 'body_template' => ':count new listing(s) appeared near ":zone": :titles.', 'email_default' => true, 'sms_default' => false],
            ['event_type' => 'gamification.level_up', 'event_category' => 'gamification', 'urgency' => NotificationUrgency::Low, 'title_template' => 'Level up! You reached :level', 'body_template' => 'Congratulations! You now have :points points and reached the :level level.', 'email_default' => true, 'sms_default' => false],
            ['event_type' => 'gamification.badge', 'event_category' => 'gamification', 'urgency' => NotificationUrgency::Low, 'title_template' => 'Badge unlocked: :badge', 'body_template' => 'You earned the ":badge" achievement badge!', 'email_default' => false, 'sms_default' => false],
            ['event_type' => 'schedule.confirm_prompt', 'event_category' => 'listings', 'urgency' => NotificationUrgency::Normal, 'title_template' => 'Confirm recurring donation', 'body_template' => 'Your scheduled donation ":title" is ready. Confirm, adjust, or skip within 30 minutes or it will auto-publish.', 'email_default' => true, 'sms_default' => false],
            ['event_type' => 'ngo.confirm_stop', 'event_category' => 'listings', 'urgency' => NotificationUrgency::Normal, 'title_template' => 'NGO collection confirmation (24h)', 'body_template' => ':ngo scheduled a bulk collection for :when. Please confirm or decline your stop.', 'email_default' => true, 'sms_default' => false],
            ['event_type' => 'dispute.opened', 'event_category' => 'safety', 'urgency' => NotificationUrgency::High, 'title_template' => 'Dispute opened on Claim #:claim_id', 'body_template' => 'A dispute (:reason) was opened on Claim #:claim_id.', 'email_default' => true, 'sms_default' => false],
            ['event_type' => 'dispute.resolved', 'event_category' => 'safety', 'urgency' => NotificationUrgency::High, 'title_template' => 'Dispute resolved', 'body_template' => 'Dispute #:dispute_id was resolved (:resolution). Note: :note', 'email_default' => true, 'sms_default' => false],
            ['event_type' => 'account.action', 'event_category' => 'account', 'urgency' => NotificationUrgency::High, 'title_template' => 'Account notice: :action', 'body_template' => 'Action taken on your account (:action). Reason: :reason', 'email_default' => true, 'sms_default' => false],
            ['event_type' => 'delivery.assigned', 'event_category' => 'claims', 'urgency' => NotificationUrgency::Normal, 'title_template' => 'Volunteer assigned to delivery', 'body_template' => ':volunteer accepted delivery for ":title".', 'email_default' => true, 'sms_default' => false],
            ['event_type' => 'message.received', 'event_category' => 'messages', 'urgency' => NotificationUrgency::Low, 'title_template' => 'New message on Claim #:claim_id', 'body_template' => ':sender sent a message regarding ":title".', 'email_default' => false, 'sms_default' => false],
        ] as $tpl) {
            NotificationTemplate::updateOrCreate(['event_type' => $tpl['event_type']], $tpl);
        }

        // F-04 / F-23 System settings (ranking weights 40/30/15/15 and operational defaults)
        foreach ([
            ['key' => 'ranking.weight_proximity', 'value' => '0.40', 'type' => 'float', 'group' => 'ranking', 'description' => 'Weight for Haversine proximity (0-1)'],
            ['key' => 'ranking.weight_urgency', 'value' => '0.30', 'type' => 'float', 'group' => 'ranking', 'description' => 'Weight for expiry urgency (0-1)'],
            ['key' => 'ranking.weight_quantity', 'value' => '0.15', 'type' => 'float', 'group' => 'ranking', 'description' => 'Weight for available quantity (0-1)'],
            ['key' => 'ranking.weight_reputation', 'value' => '0.15', 'type' => 'float', 'group' => 'ranking', 'description' => 'Weight for donor reputation (0-1)'],
            ['key' => 'claims.max_active_per_user', 'value' => '3', 'type' => 'int', 'group' => 'claims', 'description' => 'F-07 max simultaneous active claims per recipient'],
            ['key' => 'claims.default_pickup_minutes', 'value' => '120', 'type' => 'int', 'group' => 'claims', 'description' => 'F-07 default pickup deadline in minutes'],
            ['key' => 'claims.noshow_threshold', 'value' => '3', 'type' => 'int', 'group' => 'claims', 'description' => 'F-07 no-shows in 30 days triggering restriction'],
            ['key' => 'claims.restriction_days', 'value' => '7', 'type' => 'int', 'group' => 'claims', 'description' => 'F-07 restriction duration in days'],
            ['key' => 'points.min_listing_active_minutes', 'value' => '15', 'type' => 'int', 'group' => 'gamification', 'description' => 'F-10 minimum listing age before points are awarded'],
            ['key' => 'impact.co2_per_kg', 'value' => '2.5', 'type' => 'float', 'group' => 'impact', 'description' => 'F-20 kg CO2e saved per kg of food rescued'],
            ['key' => 'impact.kg_per_serving', 'value' => '0.4', 'type' => 'float', 'group' => 'impact', 'description' => 'Estimated kg per serving when unit is servings'],
        ] as $setting) {
            SystemSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
