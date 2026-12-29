<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCollectionScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isRole('ngo') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'collection_day' => ['required', 'integer', 'between:1,7'],
            'collection_time' => ['required', 'date_format:H:i'],
            'capacity' => ['required', 'numeric', 'min:1', 'max:50000'],
            'start_lat' => ['required', 'numeric', 'between:-90,90'],
            'start_lng' => ['required', 'numeric', 'between:-180,180'],
            'donor_ids' => ['required', 'array', 'min:1'],
            'donor_ids.*' => ['integer', 'exists:users,id'],
        ];
    }
}
