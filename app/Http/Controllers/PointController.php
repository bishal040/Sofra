<?php

namespace App\Http\Controllers;

use App\Models\PointRule;
use App\Models\PointTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-10 (point ledger & active rules).
 */
class PointController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('level');

        $transactions = PointTransaction::query()
            ->with('rule')
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(20);

        return view('gamification.points', [
            'user' => $user,
            'transactions' => $transactions,
            'rules' => PointRule::query()->where('active', true)->orderByDesc('points')->get(),
        ]);
    }
}
