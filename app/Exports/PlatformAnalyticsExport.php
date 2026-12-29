<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;

/**
 * CSV export for F-21 platform-wide analytics (Maatwebsite/Laravel-Excel).
 */
class PlatformAnalyticsExport implements FromArray
{
    /**
     * @param  array<int, array<int, scalar>>  $rows
     */
    public function __construct(
        private readonly array $rows,
    ) {}

    /** @return array<int, array<int, scalar>> */
    public function array(): array
    {
        return $this->rows;
    }
}
