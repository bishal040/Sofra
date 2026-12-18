<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Enums\ModerationSeverity;
use App\Enums\UserStatus;
use App\Models\AdminAction;
use App\Models\AuditLog;
use App\Models\FoodListing;
use App\Models\Level;
use App\Models\ModerationRule;
use App\Models\PointRule;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserReport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Immutable audit trail, user disciplinary/verification actions, user reports,
 * and live DB platform configuration updates (F-23b, F-23d, F-23e).
 */
class AuditService
{
    public function log(
        ?User $admin,
        string $actionType,
        ?Model $target = null,
        ?string $notes = null,
        array $metadata = [],
        ?string $ipAddress = null,
    ): AuditLog {
        if ($admin) {
            $admin->forceFill(['last_action_at' => now()])->save();
        }

        return AuditLog::create([
            'admin_id' => $admin?->id,
            'action_type' => $actionType,
            'target_type' => $target ? $target->getMorphClass() : null,
            'target_id' => $target?->getKey(),
            'notes' => $notes,
            'metadata' => $metadata ?: null,
            'ip_address' => $ipAddress ?? request()?->ip(),
            'logged_at' => now(),
        ]);
    }

    public function recordAdminAction(
        User $admin,
        ?User $targetUser,
        string $actionType,
        ?string $reason = null,
        ?string $notes = null,
    ): AdminAction {
        $action = AdminAction::create([
            'admin_id' => $admin->id,
            'target_user_id' => $targetUser?->id,
            'action_type' => $actionType,
            'reason' => $reason,
            'notes' => $notes,
            'performed_at' => now(),
        ]);

        $this->log($admin, $actionType, $targetUser, $notes ?? $reason, ['reason' => $reason]);

        return $action;
    }

    /**
     * F-23b & diagram Admin::approveNGO: warn, suspend, ban, reinstate, or verify an NGO/business account.
     */
    public function applyUserAction(
        User $admin,
        User $target,
        string $action,
        string $reason,
        ?int $days,
        NotificationEngine $notifications,
    ): User {
        return DB::transaction(function () use ($admin, $target, $action, $reason, $days, $notifications) {
            match ($action) {
                'suspend' => $target->forceFill([
                    'status' => UserStatus::Suspended,
                    'suspension_reason' => $reason,
                    'suspended_until' => now()->addDays($days ?: 7),
                ])->save(),
                'ban' => $target->forceFill([
                    'status' => UserStatus::Banned,
                    'suspension_reason' => $reason,
                    'suspended_until' => null,
                ])->save(),
                'reinstate' => $target->forceFill([
                    'status' => UserStatus::Active,
                    'suspension_reason' => null,
                    'suspended_until' => null,
                ])->save(),
                'verify_org' => $target->forceFill([
                    'organization_verified' => true,
                    'business_verified' => true,
                ])->save(),
                default => null, // warn
            };

            if (in_array($action, ['suspend', 'ban'], true)) {
                $listings = FoodListing::query()
                    ->where('user_id', $target->id)
                    ->whereIn('status', [ListingStatus::Active->value, ListingStatus::Claimed->value])
                    ->get();

                foreach ($listings as $listing) {
                    $listing->forceFill(['status' => ListingStatus::Removed, 'available_quantity' => 0])->save();
                    $listing->claims()
                        ->whereIn('status', ClaimStatus::activeValues())
                        ->update(['status' => ClaimStatus::Cancelled->value, 'concluded_at' => now()]);
                }
            }

            $this->recordAdminAction($admin, $target, "user.{$action}", $reason);
            $notifications->send($target, 'account.action', [
                'action' => ucfirst(str_replace('_', ' ', $action)),
                'reason' => $reason,
            ]);

            return $target->fresh();
        });
    }

    /**
     * F-23d: Update SystemSetting, PointRule, Level, and ModerationRule in DB without code deploy.
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePlatformConfig(User $admin, array $data): void
    {
        DB::transaction(function () use ($admin, $data) {
            foreach ($data['settings'] ?? [] as $key => $val) {
                $existing = SystemSetting::query()->where('key', $key)->first();
                if ($existing) {
                    SystemSetting::setValue($key, $val, $existing->type, $existing->group, $existing->description);
                }
            }

            foreach ($data['point_rules'] ?? [] as $id => $row) {
                PointRule::query()->where('id', $id)->update([
                    'points' => (int) ($row['points'] ?? 0),
                    'daily_limit' => isset($row['daily_limit']) && $row['daily_limit'] !== '' ? (int) $row['daily_limit'] : null,
                    'active' => ! empty($row['active']),
                ]);
            }

            foreach ($data['levels'] ?? [] as $id => $row) {
                Level::query()->where('id', $id)->update([
                    'min_points' => (int) ($row['min_points'] ?? 0),
                    'max_points' => isset($row['max_points']) && $row['max_points'] !== '' ? (int) $row['max_points'] : null,
                ]);
            }

            foreach ($data['moderation_rules'] ?? [] as $id => $row) {
                ModerationRule::query()->where('id', $id)->update([
                    'threshold' => isset($row['threshold']) && $row['threshold'] !== '' ? (float) $row['threshold'] : null,
                    'window_minutes' => isset($row['window_minutes']) && $row['window_minutes'] !== '' ? (int) $row['window_minutes'] : null,
                    'active' => ! empty($row['active']),
                ]);
            }

            if (! empty($data['new_keyword'])) {
                ModerationRule::create([
                    'rule_type' => 'keyword',
                    'keyword' => trim((string) $data['new_keyword']),
                    'severity' => ModerationSeverity::High,
                    'active' => true,
                ]);
            }

            $this->log($admin, 'config.updated', null, 'Platform configuration updated via Admin Console.');
        });
    }

    /**
     * Diagram UserReport / flagContent: file a report against another user.
     */
    public function submitUserReport(User $reporter, User $reportedUser, string $reason, ?string $description = null, string $severity = 'medium'): UserReport
    {
        return UserReport::create([
            'reporter_id' => $reporter->id,
            'reported_user_id' => $reportedUser->id,
            'reason' => $reason,
            'description' => $description,
            'severity' => $severity,
            'status' => 'open',
        ]);
    }

    public function resolveUserReport(User $admin, UserReport $report, string $status = 'resolved', ?string $notes = null): UserReport
    {
        $report->forceFill(['status' => $status])->save();
        $this->log($admin, "user_report.{$status}", $report, $notes);

        return $report->fresh();
    }
}
