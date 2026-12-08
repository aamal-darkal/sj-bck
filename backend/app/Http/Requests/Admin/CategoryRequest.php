<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CategoryRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($this->route('category'))],
            'offers_group_trips' => ['sometimes', 'boolean'],
            'trip_types' => ['required', 'array', 'min:1'],
            'trip_types.*.trip_type' => ['required', 'in:tourism,medical,educational', 'distinct'],
            'trip_types.*.is_anchor' => ['required', 'boolean'],
        ];
    }

    /**
     * Anchors (the entity chosen in the first planning stage) exist only in medical and educational trips.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ((array) $this->input('trip_types', []) as $index => $tripType) {
                    if (($tripType['trip_type'] ?? null) === 'tourism' && filter_var($tripType['is_anchor'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                        $validator->errors()->add("trip_types.{$index}.is_anchor", 'لا يكون التصنيف محورياً في الرحلات السياحية.');
                    }
                }
            },
        ];
    }
}
