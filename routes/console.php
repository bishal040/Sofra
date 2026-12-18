<?php

use App\Jobs\ArchiveOldListingsJob;
use App\Jobs\BatchProximityAlertsJob;
use App\Jobs\ExpireListingsJob;
use App\Jobs\GenerateRecurringListingsJob;
use App\Jobs\MarkUnverifiedHandoffsJob;
use App\Jobs\RefreshLeaderboardCacheJob;
use App\Jobs\ReleaseStaleVolunteerPickupsJob;
use App\Jobs\ReleaseTimedOutClaimsJob;
use App\Jobs\RequestNgoConfirmationsJob;
use App\Jobs\SendDigestJob;
use Illuminate\Support\Facades\Schedule;

// F-02: Expire overdue listings every 5 minutes & archive >30-day listings nightly
Schedule::job(new ExpireListingsJob)->everyFiveMinutes()->withoutOverlapping();
Schedule::job(new ArchiveOldListingsJob)->dailyAt('02:00');

// F-03: Check due recurring donation templates every minute (+30 min auto-publish)
Schedule::job(new GenerateRecurringListingsJob)->everyMinute()->withoutOverlapping();

// F-06: Batch proximity alerts in 5-minute windows
Schedule::job(new BatchProximityAlertsJob)->everyFiveMinutes()->withoutOverlapping();

// F-12: Refresh leaderboard cache every 15 minutes
Schedule::job(new RefreshLeaderboardCacheJob)->everyFifteenMinutes()->withoutOverlapping();

// F-18 / F-06: Morning 07:00 digest (quiet hours) and 4-hourly low-priority batch
Schedule::job(new SendDigestJob('morning'))->dailyAt('07:00');
Schedule::job(new SendDigestJob('low_priority'))->everyFourHours();

// F-07, F-08, F-13, F-14: Claim timeouts, volunteer pickup timeouts, 48h unverified, 24h NGO confirmations
Schedule::job(new ReleaseTimedOutClaimsJob)->everyFiveMinutes()->withoutOverlapping();
Schedule::job(new ReleaseStaleVolunteerPickupsJob)->everyFiveMinutes()->withoutOverlapping();
Schedule::job(new MarkUnverifiedHandoffsJob)->hourly();
Schedule::job(new RequestNgoConfirmationsJob)->hourly();
