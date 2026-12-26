<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IndexProvidersRequest extends FormRequest
{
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
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'sub_category_id' => ['nullable', 'integer', 'exists:sub_categories,id'],
            'interest_id' => ['nullable', 'integer', 'exists:interests,id'],
            'governorate_id' => ['nullable', 'integer', 'exists:governorates,id'],
            'trip_types' => ['nullable', 'array'],
            'trip_types.*' => ['in:tourism,medical,educational'],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }
}
