<?php

namespace App\Http\Controllers;

use App\Models\DietaryTag;
use App\Models\FoodCategory;
use App\Services\RankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-04 (multi-criteria search with composite ranking) & F-22 integration.
 */
class SearchController extends Controller
{
    public function __construct(
        private readonly RankingService $ranking,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $filters = $request->only([
            'q', 'category_id', 'dietary_tag_ids', 'lat', 'lng', 'radius_km',
            'min_quantity', 'min_remaining_minutes', 'delivery_welcome', 'override_allergens', 'page',
        ]);

        $results = $this->ranking->search($request->user(), $filters);

        if ($request->expectsJson()) {
            // NFR-10: Strip exact coordinates/address for household listings in JSON responses
            $data = collect($results->items())->map(function ($listing) {
                $coords = $listing->publicCoordinates();

                return [
                    'id' => $listing->id,
                    'title' => $listing->title,
                    'category' => $listing->category?->name,
                    'available_quantity' => (float) $listing->available_quantity,
                    'unit' => $listing->unit,
                    'distance_km' => $listing->distance_km,
                    'composite_score' => $listing->composite_score,
                    'remaining_minutes' => $listing->remainingMinutes(),
                    'caution' => (bool) $listing->caution,
                    'allergen_warnings' => $listing->allergen_warnings ?? [],
                    'lat' => $coords['lat'],
                    'lng' => $coords['lng'],
                    'is_approximate' => $coords['is_approximate'],
                    'url' => route('listings.show', $listing),
                ];
            });

            return response()->json([
                'data' => $data,
                'meta' => [
                    'current_page' => $results->currentPage(),
                    'last_page' => $results->lastPage(),
                    'per_page' => $results->perPage(),
                    'total' => $results->total(),
                ],
            ]);
        }

        return view('search.index', [
            'listings' => $results,
            'categories' => FoodCategory::query()->orderBy('name')->get(),
            'dietaryTags' => DietaryTag::query()->orderBy('name')->get(),
            'filters' => $filters,
            'weights' => $this->ranking->weights(),
            'defaultCenter' => config('sofra.default_center'),
        ]);
    }
}
