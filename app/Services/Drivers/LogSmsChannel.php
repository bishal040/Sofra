<?php

namespace App\Services\Drivers;

use App\Services\Contracts\SmsChannel;
use Illuminate\Support\Facades\Log;

class LogSmsChannel implements SmsChannel
{
    public function send(string $to, string $message): bool
    {
        Log::info('[Sofra SMS - log driver]', ['to' => $to, 'message' => $message]);

        return true;
    }
}
