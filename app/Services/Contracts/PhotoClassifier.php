<?php

namespace App\Services\Contracts;

/**
 * Optional AI stock-photo detection contract (Flask microservice behind feature flag, off by default).
 */
interface PhotoClassifier
{
    /** @return array{is_stock_photo: bool, confidence: float} */
    public function classify(string $absolutePath): array;
}
