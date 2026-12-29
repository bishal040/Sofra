<?php

namespace App\Http\Controllers;

use App\Services\GamificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-12 (dynamic filterable leaderboard + anonymous display toggle).
 */
class LeaderboardController extends Controller
{
    public function __construct(
        private readonly GamificationService $gamification,
    ) {}

    public function index(Request $request): View
    {
        $period = in_array($request->input('period'), ['week', 'month', 'all'], true) ? $request->input('period') : 'all';
        $category = in_array($request->input('category'), ['all', 'restaurant', 'household', 'volunteer'], true) ? $request->input('category') : 'all';

        $board = $this->gamification->getLeaderboard($period, $category, $request->user());

        return view('gamification.leaderboard', [
            'period' => $period,
            'category' => $category,
            'entries' => $board['entries'],
            'refreshedAt' => $board['refreshed_at'],
            'ownRank' => $board['own_rank'],
        ]);
    }

    public function updatePrivacy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'anonymous_leaderboard' => ['sometimes', 'boolean'],
            'anonymous_alias' => ['nullable', 'string', 'max:40'],
        ]);

        $this->gamification->updateLeaderboardPrivacy(
            $request->user(),
            ! empty($data['anonymous_leaderboard']),
            $data['anonymous_alias'] ?? null,
        );

        return back()->with('status', 'Leaderboard privacy preference updated.');
    }
}
