<?php

namespace App\Http\Controllers;

use App\Exports\PlatformAnalyticsExport;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Thin controller for F-21 (platform-wide analytics dashboard + Maatwebsite Excel CSV export).
 */
class AdminAnalyticsController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analytics,
    ) {}

    public function index(Request $request): View
    {
        [$start, $end] = $this->resolveRange($request);

        return view('admin.analytics', [
            'summary' => $this->analytics->summary($start, $end),
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
        ]);
    }

    public function exportCsv(Request $request): BinaryFileResponse
    {
        [$start, $end] = $this->resolveRange($request);
        $rows = $this->analytics->exportRows($start, $end);
        $filename = "sofra-analytics-{$start->toDateString()}-to-{$end->toDateString()}.csv";

        return Excel::download(new PlatformAnalyticsExport($rows), $filename, \Maatwebsite\Excel\Excel::CSV);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function resolveRange(Request $request): array
    {
        $start = $request->filled('start_date') ? Carbon::parse($request->input('start_date')) : now()->subDays(30);
        $end = $request->filled('end_date') ? Carbon::parse($request->input('end_date')) : now();

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        return [$start, $end];
    }
}
