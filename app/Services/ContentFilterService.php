<?php

namespace App\Services;

use App\Models\ChatThread;
use App\Models\Message;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Redacts phone numbers, email addresses, and URLs from in-platform chat messages
 * and manages claim-scoped thread messaging (F-19).
 */
class ContentFilterService
{
    public const REDACTION_PLACEHOLDER = '[Contact info hidden]';

    public const MAX_CHARS = 1000;

    /**
     * Post a sanitized, contact-redacted message to a claim thread and notify participants (F-19).
     */
    public function postMessage(ChatThread $thread, User $sender, string $rawBody, NotificationEngine $notifications): Message
    {
        if ($thread->read_only) {
            throw ValidationException::withMessages([
                'body' => 'This conversation is read-only because the claim has concluded.',
            ]);
        }

        $filtered = $this->filter($rawBody);

        $message = Message::create([
            'chat_thread_id' => $thread->id,
            'sender_id' => $sender->id,
            'body' => $filtered['body'],
            'redacted' => $filtered['redacted'],
            'sent_at' => now(),
        ]);

        $thread->loadMissing('claim.listing.donor', 'claim.claimant', 'claim.deliveryAssignment.volunteer');
        $claim = $thread->claim;
        $recipients = collect([$claim->listing->donor, $claim->claimant, $claim->deliveryAssignment?->volunteer])
            ->filter(fn ($u) => $u && $u->id !== $sender->id);

        foreach ($recipients as $other) {
            $notifications->send($other, 'message.received', [
                'claim_id' => $claim->id,
                'sender' => $sender->publicName(),
                'title' => $claim->listing->title,
            ], route('claims.show', $claim));
        }

        return $message;
    }

    /**
     * @return array{body: string, redacted: bool}
     */
    public function filter(string $text): array
    {
        $sanitized = trim(strip_tags($text));
        if (mb_strlen($sanitized) > self::MAX_CHARS) {
            $sanitized = mb_substr($sanitized, 0, self::MAX_CHARS);
        }

        $patterns = [
            // Email addresses
            '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
            // URLs (http/https/www or bare common domains)
            '/\b(?:https?:\/\/|www\.)[^\s<>"\']+/i',
            '/\b[a-z0-9\-]+\.(?:com|net|org|io|bd|me|co|gov|edu)(?:\/[^\s]*)?/i',
            // Phone numbers: international (+880...), Bangladesh local (01XXXXXXXXX), or 8+ digit sequences with separators
            '/(?<!\w)(?:\+?\d[\d\s().\-]{7,}\d)(?!\w)/',
        ];

        $redacted = false;
        $filtered = $sanitized;

        foreach ($patterns as $pattern) {
            $result = preg_replace($pattern, self::REDACTION_PLACEHOLDER, $filtered, -1, $count);
            if ($result !== null && $count > 0) {
                $filtered = $result;
                $redacted = true;
            }
        }

        return [
            'body' => $filtered,
            'redacted' => $redacted,
        ];
    }
}
