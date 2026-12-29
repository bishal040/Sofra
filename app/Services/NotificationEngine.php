<?php

namespace App\Services;

use App\Enums\DeliveryState;
use App\Enums\NotificationUrgency;
use App\Enums\UserRole;
use App\Jobs\SendNotificationJob;
use App\Mail\SofraNotificationMail;
use App\Models\Notification;
use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Services\Contracts\SmsChannel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * Centralized multi-channel context-aware notification engine (F-18).
 *
 * Channels:
 *  - in-app: ALWAYS delivered immediately
 *  - email: configurable per event category
 *  - sms: optional, uses SmsChannel (log/null driver by default)
 * Quiet hours -> queued for 07:00 digest.
 * Low-priority -> batched every 4 h via SendDigestJob.
 * Every channel attempt is logged in notification_logs.
 */
class NotificationEngine
{
    public function __construct(
        private readonly SmsChannel $sms,
    ) {}

    /**
     * Send a notification to a user for a given event key.
     *
     * @param  array<string, scalar|null>  $payload
     */
    public function send(User $user, string $eventKey, array $payload = [], ?string $url = null): Notification
    {
        $template = NotificationTemplate::query()->where('event_type', $eventKey)->first();

        $category = $template?->event_category ?? ($payload['category'] ?? 'general');
        $urgency = $template?->urgency ?? NotificationUrgency::Normal;
        $title = $this->interpolate($template?->title_template ?? ($payload['title'] ?? ucfirst(str_replace('.', ' ', $eventKey))), $payload);
        $body = $this->interpolate($template?->body_template ?? ($payload['body'] ?? ''), $payload);

        $pref = NotificationPreference::query()
            ->where('user_id', $user->id)
            ->where('event_category', $category)
            ->first();

        $emailEnabled = $pref ? $pref->email_enabled : ($template?->email_default ?? true);
        $smsEnabled = $pref ? $pref->sms_enabled : ($template?->sms_default ?? false);

        $externalChannels = [];
        if ($emailEnabled && $user->email) {
            $externalChannels[] = 'email';
        }
        if ($smsEnabled && $user->phone) {
            $externalChannels[] = 'sms';
        }

        $inQuietHours = $this->isInQuietHours($pref, now());
        $shouldBatch = $externalChannels !== [] && ($inQuietHours || $urgency === NotificationUrgency::Low);

        $deliveryState = match (true) {
            $externalChannels === [] => DeliveryState::InAppOnly,
            $shouldBatch => DeliveryState::QueuedDigest,
            default => DeliveryState::Pending,
        };

        $notification = Notification::create([
            'user_id' => $user->id,
            'type' => $eventKey,
            'event_category' => $category,
            'urgency' => $urgency,
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'channels' => $externalChannels,
            'delivery_state' => $deliveryState,
            'read' => false,
            'queued_at' => now(),
            'sent_at' => $deliveryState === DeliveryState::InAppOnly ? now() : null,
        ]);

        // In-app is always logged as delivered
        $this->log($notification, $user, 'in_app', 'delivered');

        if ($deliveryState === DeliveryState::QueuedDigest) {
            foreach ($externalChannels as $ch) {
                $reason = $inQuietHours ? 'quiet_hours_digest' : 'low_priority_batch';
                $this->log($notification, $user, $ch, 'queued', $reason);
            }
        } elseif ($deliveryState === DeliveryState::Pending) {
            SendNotificationJob::dispatch($notification->id);
        }

        return $notification;
    }

    /**
     * Convenience helper to alert all active admins.
     *
     * @param  array<string, scalar|null>  $payload
     */
    public function notifyAdmins(string $eventKey, array $payload = [], ?string $url = null): void
    {
        User::query()->where('role', UserRole::Admin->value)->each(function (User $admin) use ($eventKey, $payload, $url) {
            $this->send($admin, $eventKey, $payload, $url);
        });
    }

    /**
     * Execute external delivery (email/SMS) for a pending notification (called by SendNotificationJob).
     */
    public function deliverNow(Notification $notification): void
    {
        $notification->loadMissing('user');
        $user = $notification->user;
        if (! $user) {
            return;
        }

        $anyFailed = false;
        foreach ($notification->channels ?? [] as $channel) {
            if ($channel === 'email' && $user->email) {
                try {
                    Mail::to($user->email)->send(new SofraNotificationMail(
                        $notification->title,
                        $notification->body,
                        $notification->url,
                    ));
                    $this->log($notification, $user, 'email', 'sent');
                } catch (\Throwable $e) {
                    $anyFailed = true;
                    $this->log($notification, $user, 'email', 'failed', $e->getMessage());
                }
            } elseif ($channel === 'sms' && $user->phone) {
                $ok = $this->sms->send($user->phone, "{$notification->title}: {$notification->body}");
                $this->log($notification, $user, 'sms', $ok ? 'sent' : 'failed');
                if (! $ok) {
                    $anyFailed = true;
                }
            }
        }

        $notification->forceFill([
            'delivery_state' => $anyFailed ? DeliveryState::Failed : DeliveryState::Sent,
            'sent_at' => now(),
        ])->save();
    }

    /**
     * Flush queued digest notifications (mode: 'morning' at 07:00 for all queued, or 'low_priority' every 4 h).
     */
    public function sendDigests(string $mode = 'morning'): int
    {
        $query = Notification::query()
            ->with('user')
            ->where('delivery_state', DeliveryState::QueuedDigest->value);

        if ($mode === 'low_priority') {
            $query->where('urgency', NotificationUrgency::Low->value);
        }

        $grouped = $query->get()->groupBy('user_id');
        $sentUsers = 0;

        foreach ($grouped as $items) {
            /** @var User|null $user */
            $user = $items->first()?->user;
            if (! $user) {
                continue;
            }

            // During low-priority 4h flush, still respect quiet hours
            if ($mode === 'low_priority') {
                $anyPref = NotificationPreference::query()
                    ->where('user_id', $user->id)
                    ->whereNotNull('quiet_start')
                    ->first();
                if ($this->isInQuietHours($anyPref, now())) {
                    continue;
                }
            }

            $lines = $items->map(fn (Notification $n) => "• {$n->title}: {$n->body}")->implode("\n");
            $subject = $mode === 'morning'
                ? 'Your Morning Sofra Digest ('.$items->count().' updates)'
                : 'Your Sofra Updates ('.$items->count().')';

            if ($user->email) {
                try {
                    Mail::to($user->email)->send(new SofraNotificationMail($subject, $lines, route('notifications.index')));
                    foreach ($items as $n) {
                        $this->log($n, $user, 'email', 'sent', "digest:{$mode}");
                    }
                } catch (\Throwable $e) {
                    foreach ($items as $n) {
                        $this->log($n, $user, 'email', 'failed', $e->getMessage());
                    }
                }
            }

            Notification::query()
                ->whereIn('id', $items->pluck('id'))
                ->update([
                    'delivery_state' => DeliveryState::Sent->value,
                    'sent_at' => now(),
                ]);

            $sentUsers++;
        }

        return $sentUsers;
    }

    public function markRead(User $user, Notification $notification): Notification
    {
        if ($notification->user_id !== $user->id) {
            abort(403);
        }

        $notification->forceFill(['read' => true])->save();

        return $notification;
    }

    public function markAllRead(User $user): int
    {
        return Notification::query()
            ->where('user_id', $user->id)
            ->where('read', false)
            ->update(['read' => true]);
    }

    /**
     * F-18: Save per-category email/SMS toggles and quiet-hour window.
     *
     * @param  array<int, string>  $allCategories
     * @param  array<string, mixed>  $data
     */
    public function updatePreferences(User $user, array $allCategories, array $data): void
    {
        $cats = $data['categories'] ?? [];

        foreach ($allCategories as $cat) {
            NotificationPreference::updateOrCreate(
                ['user_id' => $user->id, 'event_category' => $cat],
                [
                    'email_enabled' => ! empty($cats[$cat]['email']),
                    'sms_enabled' => ! empty($cats[$cat]['sms']),
                    'quiet_start' => ! empty($data['quiet_start']) ? $data['quiet_start'] : null,
                    'quiet_end' => ! empty($data['quiet_end']) ? $data['quiet_end'] : null,
                ],
            );
        }
    }

    /**
     * Check whether $now falls inside the user's configured quiet window (handles overnight spans like 22:00-07:00).
     */
    public function isInQuietHours(?NotificationPreference $pref, Carbon $now): bool
    {
        if (! $pref || ! $pref->quiet_start || ! $pref->quiet_end) {
            return false;
        }

        $current = $now->format('H:i:s');
        $start = strlen($pref->quiet_start) === 5 ? $pref->quiet_start.':00' : $pref->quiet_start;
        $end = strlen($pref->quiet_end) === 5 ? $pref->quiet_end.':00' : $pref->quiet_end;

        if ($start <= $end) {
            return $current >= $start && $current < $end;
        }

        // Overnight window (e.g. 22:00 to 07:00)
        return $current >= $start || $current < $end;
    }

    /**
     * @param  array<string, scalar|null>  $payload
     */
    private function interpolate(string $template, array $payload): string
    {
        $replacements = [];
        foreach ($payload as $k => $v) {
            $replacements[':'.$k] = (string) ($v ?? '');
        }

        return strtr($template, $replacements);
    }

    private function log(Notification $notification, User $user, string $channel, string $status, ?string $detail = null): void
    {
        NotificationLog::create([
            'notification_id' => $notification->id,
            'user_id' => $user->id,
            'channel' => $channel,
            'delivery_status' => $status,
            'detail' => $detail,
            'logged_at' => now(),
        ]);
    }
}
