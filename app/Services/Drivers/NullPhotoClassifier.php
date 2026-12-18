<?php

namespace App\Services\Drivers;

use App\Services\Contracts\PhotoClassifier;

class NullPhotoClassifier implements PhotoClassifier
{
    public function classify(string $absolutePath): array
    {
        return ['is_stock_photo' => false, 'confidence' => 0.0];
    }
}
