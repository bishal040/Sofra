<?php

use App\Http\Controllers\AdminAnalyticsController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\BadgeController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DietaryController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\HandoffController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NgoController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PointController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\VolunteerController;
use App\Models\FoodListing;
use Illuminate\Support\Facades\Route;

// Public discovery: welcome, interactive map (F-05), ranked search (F-04), public listing detail
Route::post('/locale/{locale}', function (string $locale) {
    if (in_array($locale, ['bn', 'en'], true)) {
        session(['locale' => $locale]);
    }

    return response()->json(['locale' => session('locale', 'bn')]);
})->name('locale.switch');

Route::get('/', function () {
    return view('welcome', [
        'activeCount' => FoodListing::query()->publiclyDiscoverable()->count(),
        'recentListings' => FoodListing::query()->publiclyDiscoverable()->with(['category', 'donor'])->latest('published_at')->limit(6)->get(),
    ]);
})->name('home');

Route::get('/map', [MapController::class, 'index'])->name('map.index');
Route::get('/api/map/listings', [MapController::class, 'geojson'])->name('map.geojson');
Route::get('/search', [SearchController::class, 'index'])->name('search.index');

// Authenticated + verified routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile (Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Gamification (F-10, F-11, F-12)
    Route::get('/points', [PointController::class, 'index'])->name('points.index');
    Route::get('/badges', [BadgeController::class, 'index'])->name('badges.index');
    Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');
    Route::post('/leaderboard/privacy', [LeaderboardController::class, 'updatePrivacy'])->name('leaderboard.privacy');

    // Notifications (F-18)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/api/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read_all');
    Route::post('/notifications/preferences', [NotificationController::class, 'updatePreferences'])->name('notifications.preferences');

    // Claim detail, messaging (F-19), handoff (F-08), ratings (F-15), disputes (F-09), incidents (F-16)
    Route::get('/claims/{claim}', [ClaimController::class, 'show'])->name('claims.show');
    Route::post('/claims/{claim}/cancel', [ClaimController::class, 'cancel'])->name('claims.cancel');

    Route::middleware('throttle:30,1')->group(function () {
        Route::post('/claims/{claim}/confirm-receipt', [HandoffController::class, 'confirmReceipt'])->name('handoff.confirm_receipt');
        Route::post('/claims/{claim}/verify', [HandoffController::class, 'verifyDirect'])->name('handoff.verify_direct');
        Route::post('/deliveries/{assignment}/verify-pickup', [HandoffController::class, 'verifyVolunteerPickup'])->name('handoff.verify_pickup');
        Route::post('/deliveries/{assignment}/verify-delivery', [HandoffController::class, 'verifyVolunteerDelivery'])->name('handoff.verify_delivery');
    });

    Route::get('/api/threads/{thread}/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('/threads/{thread}/messages', [MessageController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('messages.store');

    Route::post('/claims/{claim}/ratings', [RatingController::class, 'store'])->name('ratings.store');
    Route::get('/disputes', [DisputeController::class, 'index'])->name('disputes.index');
    Route::post('/claims/{claim}/disputes', [DisputeController::class, 'store'])->name('disputes.store');
    Route::get('/disputes/{dispute}', [DisputeController::class, 'show'])->name('disputes.show');
    Route::post('/incidents', [IncidentController::class, 'store'])->name('incidents.store');
    Route::post('/user-reports', [IncidentController::class, 'storeUserReport'])->name('user_reports.store');

    // DONOR routes (F-01, F-03, F-14 donor stops, F-20)
    Route::middleware('role:donor')->group(function () {
        Route::get('/listings', [ListingController::class, 'index'])->name('listings.index');
        Route::get('/listings/create', [ListingController::class, 'create'])->name('listings.create');
        Route::post('/listings', [ListingController::class, 'store'])->name('listings.store');
        Route::get('/listings/{listing}/edit', [ListingController::class, 'edit'])->name('listings.edit');
        Route::put('/listings/{listing}', [ListingController::class, 'update'])->name('listings.update');
        Route::delete('/listings/{listing}', [ListingController::class, 'destroy'])->name('listings.destroy');

        Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
        Route::post('/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
        Route::post('/schedules/{schedule}/toggle', [ScheduleController::class, 'toggle'])->name('schedules.toggle');
        Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');
        Route::post('/schedule-occurrences/{occurrence}/respond', [ScheduleController::class, 'respond'])->name('schedules.respond');

        Route::get('/donor/ngo-stops', [NgoController::class, 'donorStops'])->name('ngo.donor.stops');
        Route::post('/donor/ngo-opt-in', [NgoController::class, 'toggleOptIn'])->name('ngo.donor.opt_in');
        Route::post('/donor/ngo-stops/{stop}/confirm', [NgoController::class, 'confirmStop'])->name('ngo.donor.confirm');

        Route::get('/dashboard/impact', [DashboardController::class, 'impact'])->name('dashboard.impact');
    });

    // RECIPIENT & NGO claiming (F-07)
    Route::middleware('role:recipient,ngo')->group(function () {
        Route::get('/claims', [ClaimController::class, 'index'])->name('claims.index');
        Route::post('/listings/{listing}/claim', [ClaimController::class, 'store'])->name('claims.store');
    });

    // RECIPIENT dietary preferences (F-22)
    Route::middleware('role:recipient')->group(function () {
        Route::get('/dietary', [DietaryController::class, 'edit'])->name('dietary.edit');
        Route::put('/dietary', [DietaryController::class, 'update'])->name('dietary.update');
    });

    // RECIPIENT & VOLUNTEER watch zones (F-06)
    Route::middleware('role:recipient,volunteer')->group(function () {
        Route::get('/alerts', [AlertController::class, 'index'])->name('alerts.index');
        Route::post('/alerts', [AlertController::class, 'store'])->name('alerts.store');
        Route::delete('/alerts/{zone}', [AlertController::class, 'destroy'])->name('alerts.destroy');
    });

    // VOLUNTEER delivery routes (F-13)
    Route::middleware('role:volunteer')->group(function () {
        Route::get('/volunteer/deliveries', [VolunteerController::class, 'index'])->name('volunteer.dashboard');
        Route::post('/volunteer/deliveries/{assignment}/accept', [VolunteerController::class, 'accept'])->name('volunteer.accept');
        Route::post('/volunteer/deliveries/{assignment}/en-route', [VolunteerController::class, 'markEnRoute'])->name('volunteer.en_route');
    });

    // NGO bulk collection routes (F-14)
    Route::middleware('role:ngo')->group(function () {
        Route::get('/ngo/collections', [NgoController::class, 'index'])->name('ngo.index');
        Route::post('/ngo/collections', [NgoController::class, 'store'])->name('ngo.store');
        Route::post('/ngo/stops/{stop}/verify', [NgoController::class, 'verifyStop'])->name('ngo.verify_stop');
    });

    // ADMIN routes (F-02 force expire, F-09 resolve, F-16 incidents, F-17 review, F-21 analytics, F-23 console)
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/console', [AdminController::class, 'index'])->name('console');
        Route::post('/flags/bulk-review', [AdminController::class, 'bulkReviewFlags'])->name('flags.bulk_review');
        Route::post('/flags/{flag}/review', [AdminController::class, 'reviewFlag'])->name('flags.review');
        Route::post('/abuse/{flag}/review', [AdminController::class, 'reviewAbuse'])->name('abuse.review');
        Route::post('/user-reports/{report}/review', [AdminController::class, 'reviewUserReport'])->name('user_reports.review');
        Route::post('/users/{user}/action', [AdminController::class, 'userAction'])->name('users.action');
        Route::post('/config', [AdminController::class, 'updateConfig'])->name('config.update');
        Route::post('/disputes/{dispute}/resolve', [DisputeController::class, 'resolve'])->name('disputes.resolve');
        Route::post('/incidents/{incident}/review', [IncidentController::class, 'review'])->name('incidents.review');
        Route::post('/listings/{listing}/force-expire', [ListingController::class, 'forceExpire'])->name('listings.force_expire');

        Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics');
        Route::get('/analytics/export', [AdminAnalyticsController::class, 'exportCsv'])->name('analytics.export');
    });
});

// Public listing show route placed after /listings/create so /listings/create matches first
Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('listings.show');

require __DIR__.'/auth.php';
