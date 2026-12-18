<?php

return [
    'geocoding' => [
        'driver' => env('SOFRA_GEOCODING_DRIVER', 'nominatim'), // nominatim | null
        'nominatim_url' => env('NOMINATIM_URL', 'https://nominatim.openstreetmap.org'),
        'user_agent' => env('NOMINATIM_USER_AGENT', 'SofraFoodRedistribution/1.0 (CSE470; contact@sofra.test)'),
        'privacy_offset_meters' => (int) env('SOFRA_PRIVACY_OFFSET_METERS', 200),
    ],

    'sms' => [
        // Default is 'log' (null/log driver) so the app works without external accounts
        'driver' => env('SOFRA_SMS_DRIVER', 'log'), // log | twilio
        'twilio_sid' => env('TWILIO_SID'),
        'twilio_token' => env('TWILIO_TOKEN'),
        'twilio_from' => env('TWILIO_FROM'),
    ],

    'photo_ai' => [
        // Optional Python/Flask stock-photo detection microservice, off by default
        'enabled' => (bool) env('SOFRA_PHOTO_AI_ENABLED', false),
        'endpoint' => env('SOFRA_PHOTO_AI_ENDPOINT', 'http://127.0.0.1:5001/classify'),
        'timeout_seconds' => 5,
    ],

    'default_center' => [
        'lat' => 23.8103, // Dhaka
        'lng' => 90.4125,
    ],
];
