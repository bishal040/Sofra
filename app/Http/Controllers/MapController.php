<?php

namespace App\Http\Controllers;

use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Services\GeoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-05 (interactive Leaflet map with privacy-preserving pins).
 */
class MapController extends Controller
{
    public function __construct(
        private readonly GeoService $geo,
    ) {}

    public function index(): View
    {
        return view('map.index', [
            'categories' => FoodCategory::query()->orderBy('name')->get(),
            'defaultCenter' => config('sofra.default_center'),
        ]);
    }

    /**
     * Public GeoJSON endpoint returning ONLY active, non-expired listings.
     * Household listings ALWAYS use approximate_lat/lng (F-05, NFR-10).
     */
    public function geojson(Request $request): JsonResponse
    {
        $query = FoodListing::query()
            ->publiclyDiscoverable()
            ->with([
                'donor:id,role,name,display_name,donor_type,anonymous_leaderboard,anonymous_alias',
                'category:id,name,slug',
            ]);

        if ($request->filled('category_id')) {
            $query->where('food_category_id', (int) $request->input('category_id'));
        }

        if ($request->boolean('delivery_welcome')) {
            $query->where('delivery_welcome', true);
        }

        return response()->json($this->geo->toPublicGeoJson($query->limit(500)->get()));
    }
}
