<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageRequest;
use App\Models\ChatThread;
use App\Models\Message;
use App\Services\ContentFilterService;
use App\Services\NotificationEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Thin controller for F-19 (claim-scoped polling chat with contact-info redaction).
 */
class MessageController extends Controller
{
    public function __construct(
        private readonly ContentFilterService $filter,
        private readonly NotificationEngine $notifications,
    ) {}

    public function index(Request $request, ChatThread $thread): JsonResponse
    {
        $this->authorizeParticipant($request, $thread);

        $afterId = (int) $request->query('after_id', 0);

        $messages = $thread->messages()
            ->with('sender:id,name,display_name,role')
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->get()
            ->map(fn (Message $m) => [
                'id' => $m->id,
                'sender_id' => $m->sender_id,
                'sender_name' => $m->sender?->display_name ?: $m->sender?->name,
                'body' => $m->body,
                'redacted' => (bool) $m->redacted,
                'sent_at' => $m->sent_at->format('H:i'),
                'is_mine' => $m->sender_id === $request->user()->id,
            ]);

        return response()->json([
            'read_only' => (bool) $thread->read_only,
            'messages' => $messages,
        ]);
    }

    public function store(StoreMessageRequest $request, ChatThread $thread): JsonResponse|RedirectResponse
    {
        $this->authorizeParticipant($request, $thread);

        $message = $this->filter->postMessage(
            $thread,
            $request->user(),
            $request->validated('body'),
            $this->notifications,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $message->id,
                'sender_id' => $message->sender_id,
                'sender_name' => $request->user()->display_name ?: $request->user()->name,
                'body' => $message->body,
                'redacted' => $message->redacted,
                'sent_at' => $message->sent_at->format('H:i'),
                'is_mine' => true,
            ], 201);
        }

        return back();
    }

    private function authorizeParticipant(Request $request, ChatThread $thread): void
    {
        $thread->loadMissing('claim.listing', 'claim.deliveryAssignment');
        $user = $request->user();
        $claim = $thread->claim;

        $participants = array_filter([
            $claim->user_id,
            $claim->listing->user_id,
            $claim->deliveryAssignment?->volunteer_id,
        ]);

        if (! $user->isAdmin() && ! in_array($user->id, $participants, true)) {
            abort(403);
        }
    }
}
