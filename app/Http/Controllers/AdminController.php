<?php

namespace App\Http\Controllers;

use App\Enums\AbuseFlagStatus;
use App\Enums\DisputeStatus;
use App\Enums\IncidentStatus;
use App\Enums\ModerationFlagStatus;
use App\Models\AbuseFlag;
use App\Models\AuditLog;
use App\Models\Dispute;
use App\Models\IncidentReport;
use App\Models\Level;
use App\Models\ModerationFlag;
use App\Models\ModerationRule;
use App\Models\PointRule;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserReport;
use App\Services\AuditService;
use App\Services\ModerationEngine;
use App\Services\NotificationEngine;
use App\Services\PointEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-17 (moderation review) & F-23 (admin console: queue, users, disputes, config, audit log).
 */
class AdminController extends Controller
{
    public function __construct(
        private readonly ModerationEngine $moderation,
        private readonly PointEngine $points,
        private readonly NotificationEngine $notifications,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        $flagsQuery = ModerationFlag::query()
            ->with(['listing.donor', 'rule'])
            ->where('status', ModerationFlagStatus::Pending->value)
            ->orderByRaw("CASE severity WHEN 'critical' THEN 4 WHEN 'high' THEN 3 WHEN 'medium' THEN 2 ELSE 1 END DESC")
            ->orderBy('created_at');

        if ($request->filled('severity')) {
            $flagsQuery->where('severity', $request->input('severity'));
        }

        $pendingFlags = $flagsQuery->get();

        $openDisputes = Dispute::query()
            ->with(['claim.listing', 'reporter', 'respondent', 'evidence'])
            ->whereIn('status', [DisputeStatus::Open->value, DisputeStatus::Investigating->value])
            ->oldest('opened_at')
            ->get();

        $openIncidents = IncidentReport::query()
            ->with(['listing', 'reporter', 'donor'])
            ->where('status', IncidentStatus::Open->value)
            ->oldest()
            ->get();

        $openAbuseFlags = AbuseFlag::query()
            ->with(['user', 'transaction.rule'])
            ->where('status', AbuseFlagStatus::Open->value)
            ->oldest()
            ->get();

        $openUserReports = UserReport::query()
            ->with(['reporter', 'reportedUser'])
            ->where('status', 'open')
            ->oldest()
            ->get();

        $usersQuery = User::query()->with('level')->latest();
        if ($request->filled('user_q')) {
            $kw = '%'.trim((string) $request->input('user_q')).'%';
            $usersQuery->where(fn ($q) => $q->where('name', 'like', $kw)->orWhere('email', 'like', $kw));
        }
        $users = $usersQuery->paginate(15, ['*'], 'users_page');

        return view('admin.console', [
            'pendingFlags' => $pendingFlags,
            'openDisputes' => $openDisputes,
            'openIncidents' => $openIncidents,
            'openAbuseFlags' => $openAbuseFlags,
            'openUserReports' => $openUserReports,
            'users' => $users,
            'pointRules' => PointRule::query()->orderBy('action_key')->get(),
            'levels' => Level::query()->orderBy('min_points')->get(),
            'moderationRules' => ModerationRule::query()->orderBy('rule_type')->get(),
            'settings' => SystemSetting::query()->orderBy('group')->orderBy('key')->get(),
            'auditLogs' => AuditLog::query()->with('admin')->latest('logged_at')->limit(50)->get(),
        ]);
    }

    public function reviewFlag(Request $request, ModerationFlag $flag): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,remove_warn,remove_strike'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->moderation->reviewFlag($flag, $request->user(), $data['decision'], $data['notes'] ?? null);

        return back()->with('status', "Moderation flag #{$flag->id} reviewed ({$data['decision']}).");
    }

    public function bulkReviewFlags(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'flag_ids' => ['required', 'array', 'min:1'],
            'flag_ids.*' => ['integer', 'exists:moderation_flags,id'],
            'decision' => ['required', 'in:approve,remove_warn,remove_strike'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $count = $this->moderation->bulkReview($data['flag_ids'], $request->user(), $data['decision'], $data['notes'] ?? null);

        return back()->with('status', "Bulk reviewed {$count} moderation flag(s).");
    }

    public function reviewAbuse(Request $request, AbuseFlag $flag): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:release,uphold']]);
        $this->points->reviewAbuseFlag($flag, $request->user(), $data['decision'] === 'release');

        return back()->with('status', "Abuse flag #{$flag->id} {$data['decision']}d.");
    }

    public function reviewUserReport(Request $request, UserReport $report): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:resolved,dismissed'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->audit->resolveUserReport($request->user(), $report, $data['status'], $data['notes'] ?? null);

        return back()->with('status', "User report #{$report->id} {$data['status']}.");
    }

    public function userAction(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:warn,suspend,ban,reinstate,verify_org'],
            'reason' => ['required', 'string', 'max:500'],
            'days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $this->audit->applyUserAction(
            $request->user(),
            $user,
            $data['action'],
            $data['reason'],
            isset($data['days']) ? (int) $data['days'] : null,
            $this->notifications,
        );

        return back()->with('status', "User {$user->name}: action '{$data['action']}' applied.");
    }

    public function updateConfig(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'settings' => ['sometimes', 'array'],
            'point_rules' => ['sometimes', 'array'],
            'levels' => ['sometimes', 'array'],
            'moderation_rules' => ['sometimes', 'array'],
            'new_keyword' => ['nullable', 'string', 'max:100'],
        ]);

        $this->audit->updatePlatformConfig($request->user(), $data);

        return back()->with('status', 'System configuration saved.');
    }
}
