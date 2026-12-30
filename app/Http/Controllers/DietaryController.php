<?php

namespace App\Http\Controllers;

use App\Models\AllergenTag;
use App\Models\DietaryTag;
use App\Services\RankingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-22 (recipient dietary preferences & 9 FDA allergen exclusions).
 */
class DietaryController extends Controller
{
    public function __construct(
        private readonly RankingService $ranking,
    ) {}

    public function edit(Request $request): View
    {
        $profile = $request->user()->dietaryProfile()->with(['dietaryTags', 'excludedAllergens'])->first();

        return view('dietary.edit', [
            'profile' => $profile,
            'dietaryTags' => DietaryTag::query()->orderBy('name')->get(),
            'allergens' => AllergenTag::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'dietary_tag_ids' => ['sometimes', 'array'],
            'dietary_tag_ids.*' => ['integer', 'exists:dietary_tags,id'],
            'allergen_tag_ids' => ['sometimes', 'array'],
            'allergen_tag_ids.*' => ['integer', 'exists:allergen_tags,id'],
        ]);

        $this->ranking->updateDietaryProfile(
            $request->user(),
            $data['dietary_tag_ids'] ?? [],
            $data['allergen_tag_ids'] ?? [],
        );

        return redirect()->route('dietary.edit')->with('status', 'Dietary & allergen preferences saved.');
    }
}
