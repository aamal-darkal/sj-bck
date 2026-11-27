<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ParsesNearPoint;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IndexPlacesRequest extends FormRequest
{
    use ParsesNearPoint;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'governorate_id' => ['nullable', 'integer', 'exists:governorates,id'],
            'interest_id' => ['nullable', 'integer', 'exists:interests,id'],
            'search' => ['nullable', 'string', 'max:100'],
            'outdoor' => ['nullable', 'boolean'],
            'free' => ['nullable', 'boolean'],
            ...$this->nearRules(),
        ];
    }
}
