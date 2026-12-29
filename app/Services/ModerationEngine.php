<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Enums\ModerationFlagStatus;
use App\Enums\ModerationSeverity;
use App\Models\FoodListing;
use App\Models\ModerationFlag;
use App\Models\ModerationRule;
use App\Models\Strike;
use App\Models\User;
use App\Services\Contracts\PhotoClassifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Automated moderation and fraud detection engine (F-17).
 *
 * Rules read from moderation_rules table:
 *  (a) duplicate within 2 h
 *  (b) velocity > 5 listings/hour
 *  (c) keyword blacklist
 *  (d) impossible quantity (household > 50)
 *  (optional) AI stock-photo classifier behind config flag
 */
class ModerationEngine
{
    public function __construct(
        private readonly PhotoClassifier $photoClassifier,
        private readonly NotificationEngine $notifications,
        private readonly AuditService $audit,
    ) {}

    /**
     * Evaluate a newly created listing against all active DB moderation rules.
     *
     * @return Collection<int, ModerationFlag>
     */
    public function evaluateListing(FoodListing $listing): Collection
    {
        $listing->loadMissing('donor');
        $rules = ModerationRule::query()->where('active', true)->get();
        $flags = collect();

        foreach ($rules as $rule) {
            $triggeredDetail = match ($rule->rule_type) {
                'duplicate' => $this->checkDuplicate($listing, (int) ($rule->window_minutes ?? 120)),
                'velocity' => $this->checkVelocity($listing, (int) ($rule->threshold ?? 5), (int) ($rule->window_minutes ?? 60)),
                'keyword' => $this->checkKeyword($listing, (string) $rule->keyword),
                'quantity' => $this->checkQuantity($listing, (float) ($rule->threshold ?? 50)),
                default => null,
            };

            if ($triggeredDetail !== null) {
                $flags->push(ModerationFlag::create([
                    'food_listing_id' => $listing->id,
                    'moderation_rule_id' => $rule->id,
                    'rule_triggered' => $rule->rule_type,
                    'details' => $triggeredDetail,
                    'severity' => $rule->severity,
                    'status' => ModerationFlagStatus::Pending,
                ]));
            }
        }

        // Optional AI photo check (disabled by default via config flag)
        if ($listing->photo_path && config('sofra.photo_ai.enabled')) {
            $abs = storage_path('app/public/'.$listing->photo_path);
            $result = $this->photoClassifier->classify($abs);
            if ($result['is_stock_photo']) {
                $flags->push(ModerationFlag::create([
                    'food_listing_id' => $listing->id,
                    'rule_triggered' => 'stock_photo_ai',
                    'details' => 'Flagged as potential stock photo (confidence '.round($result['confidence'] * 100).'%).',
                    'severity' => ModerationSeverity::Medium,
                    'status' => ModerationFlagStatus::Pending,
                ]));
            }
        }

        // Hide listing from public discovery if any high/critical flag was raised
        if ($flags->contains(fn (ModerationFlag $f) => $f->severity->hidesListing())) {
            $listing->forceFill(['under_review' => true])->save();
        }

        return $flags;
    }

    /**
     * Admin reviews a pending moderation flag: approve | remove_warn | remove_strike (F-17, F-23a).
     */
    public function reviewFlag(ModerationFlag $flag, User $admin, string $decision, ?string $notes = null): ModerationFlag
    {
        return DB::transaction(function () use ($flag, $admin, $decision, $notes) {
            $listing = $flag->listing()->with('donor')->firstOrFail();

            if ($decision === 'approve') {
                $flag->forceFill([
                    'status' => ModerationFlagStatus::Approved,
                    'decision' => 'approve',
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ])->save();

                // Restore visibility if no other pending high/critical flags remain
                $otherSevere = ModerationFlag::query()
                    ->where('food_listing_id', $listing->id)
                    ->where('status', ModerationFlagStatus::Pending->value)
                    ->whereIn('severity', [ModerationSeverity::High->value, ModerationSeverity::Critical->value])
                    ->exists();

                if (! $otherSevere) {
                    $listing->forceFill(['under_review' => false])->save();
                }
            } else {
                // remove_warn or remove_strike
                $flag->forceFill([
                    'status' => ModerationFlagStatus::Removed,
                    'decision' => $decision,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ])->save();

                // Mark any other pending flags on the same listing as removed too
                ModerationFlag::query()
                    ->where('food_listing_id', $listing->id)
                    ->where('status', ModerationFlagStatus::Pending->value)
                    ->update([
                        'status' => ModerationFlagStatus::Removed->value,
                        'decision' => $decision,
                        'reviewed_by' => $admin->id,
                        'reviewed_at' => now(),
                    ]);

                $listing->forceFill([
                    'status' => ListingStatus::Removed,
                    'under_review' => true,
                    'available_quantity' => 0,
                ])->save();

                $listing->claims()
                    ->whereIn('status', ClaimStatus::activeValues())
                    ->update([
                        'status' => ClaimStatus::Cancelled->value,
                        'concluded_at' => now(),
                    ]);

                $reason = $notes ?: "Listing removed due to moderation rule: {$flag->rule_triggered}";

                if ($decision === 'remove_strike') {
                    Strike::create([
                        'user_id' => $listing->user_id,
                        'reason' => $reason,
                        'source_type' => $flag->getMorphClass(),
                        'source_id' => $flag->id,
                        'issued_by' => $admin->id,
                        'issued_at' => now(),
                    ]);
                }

                $this->audit->recordAdminAction($admin, $listing->donor, "moderation.{$decision}", $reason, $notes);

                if ($listing->donor) {
                    $this->notifications->send($listing->donor, 'account.action', [
                        'action' => $decision === 'remove_strike' ? 'Listing Removed + Strike' : 'Listing Removed + Warning',
                        'reason' => $reason,
                    ]);
                }
            }

            $this->audit->log($admin, "moderation.{$decision}", $flag, $notes, ['listing_id' => $listing->id]);

            return $flag->fresh();
        });
    }

    /**
     * F-17 / diagram ModerationConsole::bulkReview: apply a decision across multiple flag IDs at once.
     *
     * @param  array<int, int>  $flagIds
     */
    public function bulkReview(array $flagIds, User $admin, string $decision, ?string $notes = null): int
    {
        $flags = ModerationFlag::query()
            ->whereIn('id', $flagIds)
            ->where('status', ModerationFlagStatus::Pending->value)
            ->get();

        foreach ($flags as $flag) {
            $this->reviewFlag($flag, $admin, $decision, $notes);
        }

        return $flags->count();
    }

    private function checkDuplicate(FoodListing $listing, int $windowMinutes): ?string
    {
        $exists = FoodListing::query()
            ->where('user_id', $listing->user_id)
            ->where('id', '!=', $listing->id)
            ->whereRaw('LOWER(title) = ?', [mb_strtolower(trim($listing->title))])
            ->where('created_at', '>=', now()->subMinutes($windowMinutes))
            ->exists();

        return $exists ? "Duplicate title posted within {$windowMinutes} minutes." : null;
    }

    private function checkVelocity(FoodListing $listing, int $limit, int $windowMinutes): ?string
    {
        $count = FoodListing::query()
            ->where('user_id', $listing->user_id)
            ->where('created_at', '>=', now()->subMinutes($windowMinutes))
            ->count();

        // F-17: velocity > 5 listings/hour
        return $count > $limit ? "Posted {$count} listings within {$windowMinutes} minutes (limit {$limit})." : null;
    }

    private function checkKeyword(FoodListing $listing, string $keyword): ?string
    {
        $kw = mb_strtolower(trim($keyword));
        if ($kw === '') {
            return null;
        }

        $haystack = mb_strtolower($listing->title.' '.($listing->description ?? '').' '.($listing->ingredients ?? ''));

        return str_contains($haystack, $kw) ? "Matched blacklisted keyword: \"{$keyword}\"." : null;
    }

    private function checkQuantity(FoodListing $listing, float $maxHouseholdQuantity): ?string
    {
        // F-17: impossible quantity (household > 50)
        if ($listing->donor?->isHouseholdDonor() && (float) $listing->quantity > $maxHouseholdQuantity) {
            return "Household listing quantity ({$listing->quantity}) exceeds threshold ({$maxHouseholdQuantity}).";
        }

        return null;
    }
}
