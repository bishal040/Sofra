<?php

namespace App\Providers;

use App\Services\Contracts\PhotoClassifier;
use App\Services\Contracts\SmsChannel;
use App\Services\Drivers\FlaskPhotoClassifier;
use App\Services\Drivers\LogSmsChannel;
use App\Services\Drivers\NullPhotoClassifier;
use App\Services\Drivers\TwilioSmsChannel;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SmsChannel::class, function () {
            return config('sofra.sms.driver') === 'twilio'
                ? new TwilioSmsChannel
                : new LogSmsChannel;
        });

        $this->app->bind(PhotoClassifier::class, function () {
            return config('sofra.photo_ai.enabled')
                ? new FlaskPhotoClassifier
                : new NullPhotoClassifier;
        });
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            $host = request()->getHost();
            if (
                request()->header('X-Forwarded-Proto') === 'https'
                || isset($_ENV['VERCEL'])
                || isset($_SERVER['VERCEL'])
                || getenv('VERCEL')
                || str_ends_with($host, '.vercel.app')
                || str_ends_with($host, '.lhr.life')
                || str_ends_with($host, '.ngrok-free.app')
                || str_ends_with($host, '.trycloudflare.com')
            ) {
                URL::forceScheme('https');
            }
        }
    }
}
