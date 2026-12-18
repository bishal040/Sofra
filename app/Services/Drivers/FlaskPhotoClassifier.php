<?php

namespace App\Services\Drivers;

use App\Services\Contracts\PhotoClassifier;
use Illuminate\Support\Facades\Http;

class FlaskPhotoClassifier implements PhotoClassifier
{
    public function classify(string $absolutePath): array
    {
        if (! config('sofra.photo_ai.enabled') || ! is_file($absolutePath)) {
            return ['is_stock_photo' => false, 'confidence' => 0.0];
        }

        try {
            $res = Http::timeout((int) config('sofra.photo_ai.timeout_seconds', 5))
                ->attach('photo', file_get_contents($absolutePath), basename($absolutePath))
                ->post((string) config('sofra.photo_ai.endpoint'));

            if ($res->successful()) {
                return [
                    'is_stock_photo' => (bool) $res->json('is_stock_photo', false),
                    'confidence' => (float) $res->json('confidence', 0.0),
                ];
            }
        } catch (\Throwable) {
            // Optional integration failure must never block listing creation
        }

        return ['is_stock_photo' => false, 'confidence' => 0.0];
    }
}
