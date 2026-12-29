<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRatingRequest;
use App\Models\Claim;
use App\Models\User;
use App\Services\ReputationService;
use Illuminate\Http\RedirectResponse;

/**
 * Thin controller for F-15 (post-handoff mutual ratings).
 */
class RatingController extends Controller
{
    public function __construct(
        private readonly ReputationService $reputation,
    ) {}

    public function store(StoreRatingRequest $request, Claim $claim): RedirectResponse
    {
        $data = $request->validated();
        $rated = User::query()->findOrFail($data['rated_id']);

        $this->reputation->submitRating(
            $claim,
            $request->user(),
            $rated,
            (int) $data['score'],
            $data['feedback'] ?? null,
        );

        return redirect()->route('claims.show', $claim)->with('status', 'Rating submitted. Thank you for your feedback!');
    }
}
