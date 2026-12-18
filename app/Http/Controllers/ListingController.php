<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreListingRequest;
use App\Models\AllergenTag;
use App\Models\DietaryTag;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Services\GeoService;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-01 (listing creation) & F-02 (lifecycle management).
 */
class ListingController extends Controller
{
    public function __construct(
        private readonly ListingService $listings,
        private readonly GeoService $geo,
    ) {}

    public function index(Request $request): View
    {
        $myListings = FoodListing::query()
            ->with(['category', 'claims'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return view('listings.index', ['listings' => $myListings]);
    }

    public function create(): View
    {
        return view('listings.create', [
            'categories' => FoodCategory::query()->orderBy('name')->get(),
            'allergens' => AllergenTag::query()->orderBy('name')->get(),
            'dietaryTags' => DietaryTag::query()->orderBy('name')->get(),
            'defaultCenter' => config('sofra.default_center'),
        ]);
    }

    public function store(StoreListingRequest $request): RedirectResponse
    {
        $listing = $this->listings->createListing(
            $request->user(),
            $request->validated(),
            $request->file('photo'),
        );

        $msg = $listing->under_review
            ? 'Listing submitted and placed under automated moderation review.'
            : 'Food listing published successfully!';

        return redirect()->route('listings.show', $listing)->with('status', $msg);
    }

    public function show(Request $request, FoodListing $listing): View
    {
        $listing->load(['donor.level', 'category', 'allergenTags', 'dietaryTags', 'claims.claimant']);

        $canViewExact = $this->geo->canViewExactLocation($request->user(), $listing);
        $coords = $canViewExact
            ? ['lat' => (float) $listing->lat, 'lng' => (float) $listing->lng, 'is_approximate' => false]
            : $listing->publicCoordinates();

        $myClaim = $request->user()
            ? $listing->claims->where('user_id', $request->user()->id)->sortByDesc('id')->first()
            : null;

        return view('listings.show', [
            'listing' => $listing,
            'canViewExact' => $canViewExact,
            'displayCoords' => $coords,
            'displayAddress' => $canViewExact ? $listing->address : 'Approximate area (exact address revealed after claim)',
            'myClaim' => $myClaim,
        ]);
    }

    public function edit(Request $request, FoodListing $listing): View
    {
        if ($listing->user_id !== $request->user()->id) {
            abort(403);
        }

        return view('listings.edit', [
            'listing' => $listing->load(['allergenTags', 'dietaryTags']),
            'categories' => FoodCategory::query()->orderBy('name')->get(),
            'allergens' => AllergenTag::query()->orderBy('name')->get(),
            'dietaryTags' => DietaryTag::query()->orderBy('name')->get(),
        ]);
    }

    public function update(StoreListingRequest $request, FoodListing $listing): RedirectResponse
    {
        if ($listing->user_id !== $request->user()->id) {
            abort(403);
        }

        $this->listings->updateListing($listing, $request->validated(), $request->file('photo'));

        return redirect()->route('listings.show', $listing)->with('status', 'Listing updated.');
    }

    public function destroy(Request $request, FoodListing $listing): RedirectResponse
    {
        $this->listings->removeListing($listing, $request->user());

        return redirect()->route('listings.index')->with('status', 'Listing removed.');
    }

    public function forceExpire(Request $request, FoodListing $listing): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:500']]);
        $this->listings->forceExpire($listing, $request->user(), $data['note']);

        return back()->with('status', 'Listing force-expired and logged.');
    }
}
