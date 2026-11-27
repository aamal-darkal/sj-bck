<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class RegisterProviderRequest extends RegisterTouristRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'business_name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'main_category_id' => ['required', 'integer', 'exists:categories,id'],
            'sub_category_ids' => ['nullable', 'array'],
            'sub_category_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('sub_categories', 'id')->where('category_id', $this->integer('main_category_id')),
            ],
        ];
    }
}
