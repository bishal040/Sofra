<?php

namespace App\Jobs;

use App\Services\GamificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * F-12: Refreshes all leaderboard caches every 15 minutes.
 */
class RefreshLeaderboardCacheJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(GamificationService $gamification): void
    {
        $gamification->refreshAllLeaderboards();
    }
}
