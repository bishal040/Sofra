<?php

namespace App\Services\Contracts;

/**
 * Optional SMS transport contract (Twilio or log/null default).
 */
interface SmsChannel
{
    public function send(string $to, string $message): bool;
}
