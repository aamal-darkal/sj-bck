<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IndexPlacesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * "near" is "latitude,longitude"; results are then limited to radius_km and sorted by distance.
     *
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
            'near' => ['nullable', 'regex:/^-?\d{1,3}(\.\d+)?,-?\d{1,3}(\.\d+)?$/'],
            'radius_km' => ['nullable', 'numeric', 'min:1', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['near.regex' => 'يجب أن يكون الموقع بصيغة خط العرض,خط الطول.'];
    }

    /**
     * @return array{0: float, 1: float}|null
     */
    public function nearPoint(): ?array
    {
        if (! $this->validated('near')) {
            return null;
        }

        [$latitude, $longitude] = array_map('floatval', explode(',', $this->validated('near')));

        return [$latitude, $longitude];
    }
}
