<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\DisputeConsequence;
use App\Enums\DisputeResolution;
use App\Enums\DisputeStatus;
use App\Enums\UserStatus;
use App\Models\Claim;
use App\Models\Dispute;
use App\Models\DisputeEvidence;
use App\Models\Strike;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Claim dispute resolution workflow (F-09).
 *
 * Rules:
 *  - Either party may open a dispute within 48 h (reason, description, <= 3 photos).
 *  - Admin resolves: favor_reporter | favor_respondent | warn_both.
 *  - Consequences: point_deduction | strike | none.
 *  - 3 lost disputes in 90 days => auto-suspension.
 */
class DisputeService
{
    public const FILING_WINDOW_HOURS = 48;

    public const MAX_PHOTOS = 3;

    public const LOST_DISPUTES_SUSPEND_THRESHOLD = 3; // F-09: 3 lost disputes in 90 days

    public const LOST_DISPUTES_WINDOW_DAYS = 90;

    public function __construct(
        private readonly PointEngine $points,
        private readonly NotificationEngine $notifications,
        private readonly AuditService $audit,
    ) {}

    /**
     * Open a dispute on a claim within 48 h (F-09).
     *
     * @param  array<int, UploadedFile>  $photos
     */
    public function openDispute(
        Claim $claim,
        User $reporter,
        string $reasonCategory,
        string $description,
        array $photos = [],
    ): Dispute {
        $claim->loadMissing(['listing', 'deliveryAssignment']);

        $donorId = $claim->listing->user_id;
        $claimantId = $claim->user_id;
        $volunteerId = $claim->deliveryAssignment?->volunteer_id;

        if (! in_array($reporter->id, array_filter([$donorId, $claimantId, $volunteerId]), true)) {
            abort(403, 'You are not a party to this claim.');
        }

        // F-09: 48 h filing window from handoff/conclusion (or claim creation if still active)
        $referenceTime = $claim->fulfilled_at ?? $claim->concluded_at ?? $claim->claimed_at;
        if ($referenceTime && $referenceTime->copy()->addHours(self::FILING_WINDOW_HOURS)->isPast()) {
            throw ValidationException::withMessages([
                'claim' => 'Disputes must be filed within '.self::FILING_WINDOW_HOURS.' hours of the transaction.',
            ]);
        }

        if (count($photos) > self::MAX_PHOTOS) {
            throw ValidationException::withMessages([
                'photos' => 'You may upload at most '.self::MAX_PHOTOS.' evidence photos.',
            ]);
        }

        $respondentId = $reporter->id === $donorId ? $claimantId : $donorId;

        return DB::transaction(function () use ($claim, $reporter, $respondentId, $reasonCategory, $description, $photos) {
            $dispute = Dispute::create([
                'claim_id' => $claim->id,
                'reporter_id' => $reporter->id,
                'respondent_id' => $respondentId,
                'reason_category' => $reasonCategory,
                'description' => trim($description),
                'status' => DisputeStatus::Open,
                'opened_at' => now(),
            ]);

            foreach ($photos as $photo) {
                $path = $photo->store('disputes', 'public');
                DisputeEvidence::create([
                    'dispute_id' => $dispute->id,
                    'file_path' => $path,
                    'uploaded_at' => now(),
                ]);
            }

            if ($claim->status !== ClaimStatus::Disputed) {
                $claim->forceFill([
                    'status_before_dispute' => $claim->status->value,
                    'status' => ClaimStatus::Disputed,
                ])->save();
            }

            $this->notifications->notifyAdmins('dispute.opened', [
                'claim_id' => $claim->id,
                'reason' => $reasonCategory,
            ], route('admin.console'));

            if ($respondent = User::find($respondentId)) {
                $this->notifications->send($respondent, 'dispute.opened', [
                    'claim_id' => $claim->id,
                    'reason' => $reasonCategory,
                ], route('disputes.show', $dispute));
            }

            return $dispute->fresh(['evidence', 'claim']);
        });
    }

    /**
     * Admin resolves a dispute with ruling and consequences (F-09).
     */
    public function resolveDispute(
        Dispute $dispute,
        User $admin,
        DisputeResolution $resolution,
        DisputeConsequence $consequence,
        ?string $note = null,
        int $pointDeduction = 25,
    ): Dispute {
        if ($dispute->status === DisputeStatus::Resolved) {
            throw ValidationException::withMessages(['dispute' => 'This dispute has already been resolved.']);
        }

        return DB::transaction(function () use ($dispute, $admin, $resolution, $consequence, $note, $pointDeduction) {
            $dispute->loadMissing(['reporter', 'respondent', 'claim']);

            $loser = match ($resolution) {
                DisputeResolution::FavorReporter => $dispute->respondent,
                DisputeResolution::FavorRespondent => $dispute->reporter,
                DisputeResolution::WarnBoth => null,
            };

            $dispute->forceFill([
                'status' => DisputeStatus::Resolved,
                'resolution' => $resolution,
                'consequence' => $consequence,
                'loser_id' => $loser?->id,
                'resolution_note' => $note,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ])->save();

            // Apply consequence to the losing party (or warn both)
            if ($loser) {
                if ($consequence === DisputeConsequence::PointDeduction) {
                    $this->points->deduct($loser, $pointDeduction, "Lost Dispute #{$dispute->id}: {$note}", $admin, $dispute->claim);
                } elseif ($consequence === DisputeConsequence::Strike) {
                    Strike::create([
                        'user_id' => $loser->id,
                        'reason' => "Lost Dispute #{$dispute->id}: ".($note ?: $dispute->reason_category),
                        'source_type' => $dispute->getMorphClass(),
                        'source_id' => $dispute->id,
                        'issued_by' => $admin->id,
                        'issued_at' => now(),
                    ]);
                }

                // F-09: 3 lost disputes in 90 days => auto-suspension
                $lostCount = Dispute::query()
                    ->where('loser_id', $loser->id)
                    ->where('status', DisputeStatus::Resolved->value)
                    ->where('resolved_at', '>=', now()->subDays(self::LOST_DISPUTES_WINDOW_DAYS))
                    ->count();

                if ($lostCount >= self::LOST_DISPUTES_SUSPEND_THRESHOLD) {
                    $loser->forceFill([
                        'status' => UserStatus::Suspended,
                        'suspension_reason' => 'Auto-suspended: 3 lost disputes within 90 days (F-09).',
                        'suspended_until' => now()->addDays(14),
                    ])->save();

                    $this->audit->recordAdminAction(
                        $admin,
                        $loser,
                        'user.auto_suspended_disputes',
                        '3 lost disputes in 90 days',
                        "Triggered by Dispute #{$dispute->id}",
                    );
                }
            }

            // Restore claim status if it was moved to disputed
            if ($dispute->claim && $dispute->claim->status === ClaimStatus::Disputed && $dispute->claim->status_before_dispute) {
                $dispute->claim->forceFill(['status' => $dispute->claim->status_before_dispute])->save();
            }

            $this->audit->log($admin, 'dispute.resolved', $dispute, $note, [
                'resolution' => $resolution->value,
                'consequence' => $consequence->value,
                'loser_id' => $loser?->id,
            ]);

            foreach (array_filter([$dispute->reporter, $dispute->respondent]) as $party) {
                $this->notifications->send($party, 'dispute.resolved', [
                    'dispute_id' => $dispute->id,
                    'resolution' => $resolution->label(),
                    'note' => $note ?: 'No additional note.',
                ], route('disputes.show', $dispute));
            }

            return $dispute->fresh();
        });
    }
}
