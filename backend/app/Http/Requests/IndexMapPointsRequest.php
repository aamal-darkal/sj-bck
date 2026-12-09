<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ParsesNearPoint;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Filters for the map: the place and service filters plus the visible area ("bounds=south,west,north,east").
 * Filters that belong to one kind only (governorate, outdoor, free for places; category, sub-category, bookable for services)
 * leave the other kind out; sending both kinds of filter returns nothing.
 */
class IndexMapPointsRequest extends FormRequest
{
    use ParsesNearPoint {
        messages as nearMessages;
    }

    public const LIMIT = 300;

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
            'type' => ['nullable', 'in:places,services,both'],
            'bounds' => ['nullable', 'regex:/^-?\d{1,3}(\.\d+)?(,-?\d{1,3}(\.\d+)?){3}$/'],
            'search' => ['nullable', 'string', 'max:100'],
            'interest_id' => ['nullable', 'integer', 'exists:interests,id'],
            'governorate_id' => ['nullable', 'integer', 'exists:governorates,id'],
            'outdoor' => ['nullable', 'boolean'],
            'free' => ['nullable', 'boolean'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'sub_category_id' => ['nullable', 'integer', 'exists:sub_categories,id'],
            'bookable' => ['nullable', 'boolean'],
            ...$this->nearRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->nearMessages(),
            'bounds.regex' => 'يجب أن تكون حدود الخريطة بصيغة الجنوب,الغرب,الشمال,الشرق.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $bounds = $this->bounds();

                if ($bounds && ($bounds[0] >= $bounds[2] || $bounds[1] >= $bounds[3])) {
                    $validator->errors()->add('bounds', 'يجب أن يكون الجنوب قبل الشمال والغرب قبل الشرق.');
                }
            },
        ];
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float}|null south, west, north, east
     */
    public function bounds(): ?array
    {
        $value = $this->input('bounds');

        if (! is_string($value) || $value === '') {
            return null;
        }

        $parts = array_map('floatval', explode(',', $value));

        return count($parts) === 4 ? [$parts[0], $parts[1], $parts[2], $parts[3]] : null;
    }

    public function includesPlaces(): bool
    {
        return $this->input('type', 'both') !== 'services' && ! $this->hasServiceOnlyFilter();
    }

    public function includesServices(): bool
    {
        return $this->input('type', 'both') !== 'places' && ! $this->hasPlaceOnlyFilter();
    }

    private function hasPlaceOnlyFilter(): bool
    {
        return $this->filled('governorate_id') || $this->filled('outdoor') || $this->boolean('free');
    }

    private function hasServiceOnlyFilter(): bool
    {
        return $this->filled('category_id') || $this->filled('sub_category_id') || $this->boolean('bookable');
    }
}
