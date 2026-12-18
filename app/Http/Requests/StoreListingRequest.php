<?php

namespace App\Http\Requests;

use App\Enums\FoodUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDonor() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1500'],
            'food_category_id' => ['required', 'integer', 'exists:food_categories,id'],
            'quantity' => ['required', 'numeric', 'min:0.1', 'max:10000'],
            'unit' => ['required', Rule::in(FoodUnit::values())],
            'is_cooked' => ['sometimes', 'boolean'],
            'prepared_at' => ['required', 'date'],
            'safe_until' => ['required', 'date', 'after:prepared_at'],
            'printed_expiry' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'max:4096'], // 4 MB max
            'address' => ['required', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'delivery_welcome' => ['sometimes', 'boolean'],
            'disclaimer_accepted' => ['sometimes', 'boolean'],
            'ingredients' => ['nullable', 'string', 'max:1000'],
            'preparation_conditions' => ['nullable', 'string', 'max:1000'],
            'pickup_window_minutes' => ['sometimes', 'integer', 'min:15', 'max:720'],
            'partial_claims_allowed' => ['sometimes', 'boolean'],
            'allergen_tag_ids' => ['sometimes', 'array'],
            'allergen_tag_ids.*' => ['integer', 'exists:allergen_tags,id'],
            'dietary_tag_ids' => ['sometimes', 'array'],
            'dietary_tag_ids.*' => ['integer', 'exists:dietary_tags,id'],
        ];
    }
}
