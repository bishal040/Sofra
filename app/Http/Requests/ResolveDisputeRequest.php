<?php

namespace App\Http\Requests;

use App\Enums\DisputeConsequence;
use App\Enums\DisputeResolution;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolveDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'resolution' => ['required', Rule::in(DisputeResolution::values())],
            'consequence' => ['required', Rule::in(DisputeConsequence::values())],
            'resolution_note' => ['required', 'string', 'max:1000'],
            'point_deduction' => ['sometimes', 'integer', 'min:0', 'max:500'],
        ];
    }
}
