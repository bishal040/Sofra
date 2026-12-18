<?php

namespace Database\Factories;

use App\Enums\ListingStatus;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FoodListing>
 */
class FoodListingFactory extends Factory
{
    protected $model = FoodListing::class;

    public function definition(): array
    {
        $lat = fake()->randomFloat(6, 23.72, 23.88);
        $lng = fake()->randomFloat(6, 90.35, 90.44);
        $qty = fake()->numberBetween(2, 20);
        $preparedAt = now()->subMinutes(30);

        return [
            'user_id' => User::factory()->donor(),
            'food_category_id' => fn () => FoodCategory::query()->first()?->id ?? FoodCategory::create([
                'name' => 'Cooked Meals',
                'slug' => 'cooked',
                'max_safe_hours' => 12,
                'is_high_risk' => false,
            ])->id,
            'title' => fake()->randomElement([
                'Chicken Biryani Portions',
                'Fresh Vegetable Curry & Rice',
                'Assorted Bakery Breads',
                'Packaged Dry Lentils & Rice',
                'Beef Tehari Boxes',
                'Fresh Seasonal Fruits',
            ]),
            'description' => fake()->sentence(12),
            'quantity' => $qty,
            'available_quantity' => $qty,
            'fulfilled_quantity' => 0,
            'unit' => 'servings',
            'is_cooked' => true,
            'prepared_at' => $preparedAt,
            'safe_until' => $preparedAt->copy()->addHours(8),
            'status' => ListingStatus::Active,
            'delivery_welcome' => true,
            'disclaimer_accepted' => true,
            'pickup_window_minutes' => 120,
            'partial_claims_allowed' => true,
            'caution' => false,
            'under_review' => false,
            'address' => fake()->streetAddress().', Dhaka',
            'lat' => $lat,
            'lng' => $lng,
            'approximate_lat' => round($lat + 0.0018, 7),
            'approximate_lng' => round($lng + 0.0018, 7),
            'published_at' => now()->subMinutes(20),
        ];
    }
}
