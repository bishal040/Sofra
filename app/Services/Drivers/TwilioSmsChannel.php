<?php

namespace App\Services\Drivers;

use App\Services\Contracts\SmsChannel;
use Illuminate\Support\Facades\Http;

class TwilioSmsChannel implements SmsChannel
{
    public function send(string $to, string $message): bool
    {
        $sid = config('sofra.sms.twilio_sid');
        $token = config('sofra.sms.twilio_token');
        $from = config('sofra.sms.twilio_from');

        if (! $sid || ! $token || ! $from) {
            return false;
        }

        $res = Http::withBasicAuth($sid, $token)
            ->asForm()
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'From' => $from,
                'To' => $to,
                'Body' => $message,
            ]);

        return $res->successful();
    }
}
