<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\Rating;
use App\Models\ReputationScore;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mutual post-handoff rating & exponentially decayed rolling reputation (F-15).
 *
 * Rules:
 *  - 1-5 stars + optional feedback <= 500 chars within 72 h after handoff, once per party per claim
 *  - Reputation = weighted average of last 30 ratings with exponential decay (weight = exp(-lambda * index))
 *  - Score < 2.5 => admin flag
 */
class ReputationService
{
    public const RATING_WINDOW_HOURS = 72;

    public const LAST_N_RATINGS = 30;

    public const DECAY_LAMBDA = 0.08; // newer ratings carry higher weight

    public const NEUTRAL_SCORE = 3.5; // diagram: neutralScore for unrated users

    public const LOW_SCORE_THRESHOLD = 2.5;

    public function effectiveScore(User $user): float
    {
        return $user->reputation_score !== null ? (float) $user->reputation_score : self::NEUTRAL_SCORE;
    }

    public function __construct(
        private readonly PointEngine $points,
        private readonly NotificationEngine $notifications,
    ) {}

    /**
     * Pure weighted average with exponential decay (newest first).
     *
     * @param  array<int, int|float>  $scoresNewestFirst
     */
    public function calculateDecayedAverage(array $scoresNewestFirst): float
    {
        if ($scoresNewestFirst === []) {
            return 0.0;
        }

        $slice = array_slice(array_values($scoresNewestFirst), 0, self::LAST_N_RATINGS);
        $weightedSum = 0.0;
        $totalWeight = 0.0;

        foreach ($slice as $index => $score) {
            $w = exp(-self::DECAY_LAMBDA * $index);
            $weightedSum += $score * $w;
            $totalWeight += $w;
        }

        return round($weightedSum / max(1e-9, $totalWeight), 2);
    }

    /**
     * Submit a rating for a fulfilled claim within the 72 h window (F-15).
     */
    public function submitRating(Claim $claim, User $rater, User $rated, int $score, ?string $feedback = null): Rating
    {
        if ($claim->status !== ClaimStatus::Fulfilled || ! $claim->fulfilled_at) {
            throw ValidationException::withMessages(['claim' => 'Only fulfilled claims can be rated.']);
        }

        // F-15: 72 h rating window
        if ($claim->fulfilled_at->copy()->addHours(self::RATING_WINDOW_HOURS)->isPast()) {
            throw ValidationException::withMessages(['claim' => 'The 72-hour rating window has closed.']);
        }

        if ($rater->id === $rated->id) {
            throw ValidationException::withMessages(['rated' => 'You cannot rate yourself.']);
        }

        // Ensure both users were participants on this claim
        $claim->loadMissing(['listing', 'deliveryAssignment']);
        $participants = array_filter([
            $claim->user_id,
            $claim->listing?->user_id,
            $claim->deliveryAssignment?->volunteer_id,
        ]);

        if (! in_array($rater->id, $participants, true) || ! in_array($rated->id, $participants, true)) {
            throw ValidationException::withMessages(['claim' => 'You are not authorized to rate this participant.']);
        }

        $duplicate = Rating::query()
            ->where('claim_id', $claim->id)
            ->where('rater_id', $rater->id)
            ->where('rated_id', $rated->id)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages(['claim' => 'You have already rated this user for this claim.']);
        }

        return DB::transaction(function () use ($claim, $rater, $rated, $score, $feedback) {
            $rating = Rating::create([
                'claim_id' => $claim->id,
                'rater_id' => $rater->id,
                'rated_id' => $rated->id,
                'score' => max(1, min(5, $score)),
                'feedback' => $feedback ? mb_substr(trim($feedback), 0, 500) : null,
                'rated_at' => now(),
            ]);

            $this->recalculateReputation($rated);

            // F-10: High donor rating bonus (+5)
            if ($rated->id === $claim->listing?->user_id) {
                $this->points->awardForHighRating($rated->fresh(), $claim, $rating->score);
            }

            return $rating;
        });
    }

    /**
     * Recompute rolling reputation from last 30 ratings and flag admin if < 2.5 (F-15).
     */
    public function recalculateReputation(User $user): ReputationScore
    {
        $scores = Rating::query()
            ->where('rated_id', $user->id)
            ->orderByDesc('rated_at')
            ->orderByDesc('id')
            ->limit(self::LAST_N_RATINGS)
            ->pluck('score')
            ->all();

        $avg = $this->calculateDecayedAverage($scores);
        $count = count($scores);
        $flagged = $count > 0 && $avg < self::LOW_SCORE_THRESHOLD;

        $record = ReputationScore::updateOrCreate(
            ['user_id' => $user->id],
            ['score' => $avg, 'rating_count' => $count, 'flagged' => $flagged],
        );

        $user->forceFill(['reputation_score' => $count > 0 ? $avg : null])->save();

        if ($flagged) {
            $this->notifications->notifyAdmins('account.action', [
                'action' => 'Low Reputation Alert',
                'reason' => "User #{$user->id} ({$user->name}) dropped to {$avg}/5.0.",
            ], route('admin.console'));
        }

        return $record;
    }
}
