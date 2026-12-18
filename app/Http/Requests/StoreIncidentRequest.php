<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'food_listing_id' => ['required', 'integer', 'exists:food_listings,id'],
            'claim_id' => ['nullable', 'integer', 'exists:claims,id'],
            'reason_category' => ['required', 'string', 'in:spoiled,contaminated,allergen_unlisted,improper_storage,illness,other'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ];
    }
}
