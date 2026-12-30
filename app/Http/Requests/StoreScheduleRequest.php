<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreScheduleRequest extends FormRequest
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
            'description' => ['nullable', 'string', 'max:1000'],
            'food_category_id' => ['required', 'integer', 'exists:food_categories,id'],
            'quantity' => ['required', 'numeric', 'min:0.1', 'max:10000'],
            'unit' => ['required', 'string', 'max:20'],
            'is_cooked' => ['sometimes', 'boolean'],
            'delivery_welcome' => ['sometimes', 'boolean'],
            'address' => ['required', 'string', 'max:255'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'recurrence_days' => ['required', 'array', 'min:1'],
            'recurrence_days.*' => ['integer', 'between:1,7'],
            'auto_post_time' => ['required', 'date_format:H:i'],
            'safe_duration_hours' => ['required', 'numeric', 'min:1', 'max:48'],
        ];
    }
}
