<?php

namespace App\Http\Controllers;

use App\Models\Badge;
use App\Models\Level;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-11 (donor/volunteer levels & milestone badges).
 */
class BadgeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load(['level', 'badgeAwards']);
        $earnedIds = $user->badgeAwards->pluck('badge_id')->all();

        return view('gamification.badges', [
            'user' => $user,
            'levels' => Level::query()->orderBy('min_points')->get(),
            'badges' => Badge::query()->where('active', true)->get(),
            'earnedIds' => $earnedIds,
        ]);
    }
}
