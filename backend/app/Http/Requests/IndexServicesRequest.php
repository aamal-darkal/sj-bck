<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ParsesNearPoint;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IndexServicesRequest extends FormRequest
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
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'sub_category_id' => ['nullable', 'integer', 'exists:sub_categories,id'],
            'search' => ['nullable', 'string', 'max:100'],
            'bookable' => ['nullable', 'boolean'],
            ...$this->nearRules(),
        ];
    }
}
