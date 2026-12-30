<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Services\NotificationEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-18 (notifications inbox, polling badge, preferences & quiet hours).
 */
class NotificationController extends Controller
{
    public const CATEGORIES = ['claims', 'listings', 'alerts', 'gamification', 'safety', 'messages', 'account'];

    public function __construct(
        private readonly NotificationEngine $notifications,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('notifications.index', [
            'notifications' => Notification::query()->where('user_id', $user->id)->latest()->paginate(20),
            'preferences' => NotificationPreference::query()->where('user_id', $user->id)->get()->keyBy('event_category'),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function poll(Request $request): JsonResponse
    {
        $user = $request->user();
        $unread = Notification::query()->where('user_id', $user->id)->where('read', false)->count();
        $latest = Notification::query()->where('user_id', $user->id)->latest()->limit(5)->get(['id', 'title', 'body', 'url', 'read', 'created_at']);

        return response()->json([
            'unread_count' => $unread,
            'latest' => $latest,
        ]);
    }

    public function markRead(Request $request, Notification $notification): RedirectResponse
    {
        $updated = $this->notifications->markRead($request->user(), $notification);

        return $updated->url ? redirect($updated->url) : back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->notifications->markAllRead($request->user());

        return back()->with('status', 'All notifications marked as read.');
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'quiet_start' => ['nullable', 'date_format:H:i'],
            'quiet_end' => ['nullable', 'date_format:H:i'],
            'categories' => ['sometimes', 'array'],
        ]);

        $this->notifications->updatePreferences($request->user(), self::CATEGORIES, $data);

        return redirect()->route('notifications.index')->with('status', 'Notification preferences & quiet hours saved.');
    }
}
