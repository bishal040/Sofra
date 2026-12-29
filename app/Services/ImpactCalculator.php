<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\DashboardCache;
use App\Models\ImpactMetric;
use App\Models\Level;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Donor environmental impact calculator & 1-hour cached dashboard payload (F-20).
 *
 * Conversion: 1 kg food saved ≈ 2.5 kg CO2e (SystemSetting: impact.co2_per_kg).
 */
class ImpactCalculator
{
    public const CACHE_TTL_MINUTES = 60; // F-20: cached 1 h

    public function __construct(
        private readonly GamificationService $gamification,
    ) {}

    /**
     * Pure conversion helper (unit-tested directly).
     *
     * @return array{food_kg: float, co2_kg: float, meals: float}
     */
    public function convertQuantity(float $quantity, string $unit = 'servings', ?float $co2Factor = null, ?float $kgPerServing = null): array
    {
        $co2 = $co2Factor ?? (float) SystemSetting::getValue('impact.co2_per_kg', 2.5);
        $kgServ = $kgPerServing ?? (float) SystemSetting::getValue('impact.kg_per_serving', 0.4);

        $foodKg = match ($unit) {
            'kg', 'liters' => $quantity,
            'packs' => $quantity * 0.5,
            default => $quantity * $kgServ, // servings / items
        };

        $meals = $unit === 'servings' ? $quantity : ($foodKg / max(0.1, $kgServ));

        return [
            'food_kg' => round($foodKg, 2),
            'co2_kg' => round($foodKg * $co2, 2),
            'meals' => round($meals, 1),
        ];
    }

    /**
     * Return cached donor impact payload (refreshed every 1 h, or immediately if $forceRefresh).
     *
     * @return array<string, mixed>
     */
    public function forDonor(User $donor, bool $forceRefresh = false): array
    {
        if (! $forceRefresh) {
            $cached = DashboardCache::query()
                ->where('user_id', $donor->id)
                ->where('key', 'donor_impact')
                ->first();

            if ($cached && $cached->isFresh()) {
                return $cached->payload;
            }
        }

        $fulfilled = Claim::query()
            ->with('listing:id,user_id,unit')
            ->where('status', ClaimStatus::Fulfilled->value)
            ->whereHas('listing', fn ($q) => $q->where('user_id', $donor->id))
            ->get();

        $totalQty = 0.0;
        $foodKg = 0.0;
        $co2Kg = 0.0;
        $meals = 0.0;
        $dailyCounts = [];
        $monthlyTrend = [];

        foreach ($fulfilled as $claim) {
            $qty = (float) $claim->quantity_claimed;
            $conv = $this->convertQuantity($qty, $claim->listing?->unit ?? 'servings');
            $totalQty += $qty;
            $foodKg += $conv['food_kg'];
            $co2Kg += $conv['co2_kg'];
            $meals += $conv['meals'];

            $dt = $claim->fulfilled_at ?? $claim->updated_at;
            if ($dt) {
                $day = Carbon::parse($dt)->toDateString();
                $month = Carbon::parse($dt)->format('Y-m');
                $dailyCounts[$day] = ($dailyCounts[$day] ?? 0) + 1;
                $monthlyTrend[$month] = ($monthlyTrend[$month] ?? 0.0) + $conv['food_kg'];
            }
        }

        // Current & longest streak
        $longestStreak = $this->gamification->longestDonationStreak($donor);
        $currentStreak = 0;
        $cursor = now()->toDateString();
        while (isset($dailyCounts[$cursor])) {
            $currentStreak++;
            $cursor = Carbon::parse($cursor)->subDay()->toDateString();
        }

        // Platform average comparison
        $avgFoodKg = (float) ImpactMetric::query()->avg('food_saved_kg');
        $averageRatio = $avgFoodKg > 0 ? round($foodKg / $avgFoodKg, 2) : ($foodKg > 0 ? 1.0 : 0.0);

        // Next level progress
        $donor->loadMissing('level', 'badges');
        $nextLevel = Level::query()
            ->where('min_points', '>', (int) $donor->total_points)
            ->orderBy('min_points')
            ->first();

        $levelProgress = 100.0;
        if ($nextLevel) {
            $floor = $donor->level?->min_points ?? 0;
            $span = max(1, $nextLevel->min_points - $floor);
            $levelProgress = round(min(100, max(0, (($donor->total_points - $floor) / $span) * 100)), 1);
        }

        // Persist snapshot in impact_metrics
        ImpactMetric::updateOrCreate(
            ['user_id' => $donor->id],
            [
                'donation_count' => $fulfilled->count(),
                'total_quantity' => round($totalQty, 2),
                'food_saved_kg' => round($foodKg, 2),
                'co2_saved_kg' => round($co2Kg, 2),
                'meals' => round($meals, 1),
                'current_streak' => $currentStreak,
                'longest_streak' => $longestStreak,
                'average_ratio' => $averageRatio,
                'percentile' => 0,
            ],
        );

        // Build 90-day calendar heatmap array
        $heatmap = [];
        for ($i = 89; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $heatmap[] = ['date' => $d, 'count' => $dailyCounts[$d] ?? 0];
        }

        // Last 6 months trend
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i)->format('Y-m');
            $months[] = ['month' => $m, 'kg' => round($monthlyTrend[$m] ?? 0.0, 2)];
        }

        $payload = [
            'donation_count' => $fulfilled->count(),
            'total_quantity' => round($totalQty, 2),
            'food_saved_kg' => round($foodKg, 2),
            'co2_saved_kg' => round($co2Kg, 2),
            'meals' => round($meals, 1),
            'current_streak' => $currentStreak,
            'longest_streak' => $longestStreak,
            'average_ratio' => $averageRatio,
            'platform_avg_kg' => round($avgFoodKg, 2),
            'points' => (int) $donor->total_points,
            'level' => $donor->level?->name ?? 'Bronze',
            'level_icon' => $donor->level?->badge_icon ?? '🥉',
            'next_level' => $nextLevel?->name,
            'next_level_points' => $nextLevel?->min_points,
            'level_progress_pct' => $levelProgress,
            'badges' => $donor->badges->map(fn ($b) => ['name' => $b->name, 'icon' => $b->icon, 'description' => $b->description])->values()->all(),
            'heatmap' => $heatmap,
            'monthly_trend' => $months,
            'refreshed_at' => now()->toIso8601String(),
        ];

        DashboardCache::updateOrCreate(
            ['user_id' => $donor->id, 'key' => 'donor_impact'],
            ['payload' => $payload, 'refreshed_at' => now(), 'ttl_minutes' => self::CACHE_TTL_MINUTES],
        );

        return $payload;
    }
}
