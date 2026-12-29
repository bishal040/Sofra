<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role?->value, ['recipient', 'ngo'], true);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'quantity_claimed' => ['required', 'numeric', 'min:0.1'],
            'delivery_requested' => ['sometimes', 'boolean'],
            'dropoff_address' => ['nullable', 'required_if:delivery_requested,1', 'string', 'max:255'],
            'dropoff_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'dropoff_lng' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
