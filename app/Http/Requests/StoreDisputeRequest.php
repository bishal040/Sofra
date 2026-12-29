<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason_category' => ['required', 'string', 'in:no_show,spoiled_food,wrong_quantity,misrepresented,rude_conduct,other'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'photos' => ['sometimes', 'array', 'max:3'], // F-09 max 3 photos
            'photos.*' => ['image', 'max:4096'],
        ];
    }
}
