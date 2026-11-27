<?php

namespace App\Http\Requests\Concerns;

/**
 * "near=latitude,longitude" with an optional "radius_km" (1–500, default 25).
 */
trait ParsesNearPoint
{
    /**
     * @return array<string, array<int, string>>
     */
    protected function nearRules(): array
    {
        return [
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

    public function radiusKm(): float
    {
        return (float) ($this->validated('radius_km') ?? 25);
    }
}
