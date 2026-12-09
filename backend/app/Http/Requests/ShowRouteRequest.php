<?php

namespace App\Http\Requests;

use App\Rules\WithinSyria;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * "from" and "to" are "latitude,longitude" points inside Syria.
 */
class ShowRouteRequest extends FormRequest
{
    private const POINT = '/^-?\d{1,3}(\.\d+)?,-?\d{1,3}(\.\d+)?$/';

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
            'from' => ['required', 'string', 'regex:'.self::POINT],
            'to' => ['required', 'string', 'regex:'.self::POINT],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from.regex' => 'يجب أن تكون نقطة البداية بصيغة خط العرض,خط الطول.',
            'to.regex' => 'يجب أن تكون نقطة الوصول بصيغة خط العرض,خط الطول.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach (['from' => 'نقطة البداية', 'to' => 'نقطة الوصول'] as $key => $label) {
                    if ($validator->errors()->has($key)) {
                        continue;
                    }

                    [$latitude, $longitude] = $this->point($key);

                    foreach (['latitude' => $latitude, 'longitude' => $longitude] as $axis => $value) {
                        [$min, $max] = WithinSyria::BOUNDS[$axis];

                        if ($value < $min || $value > $max) {
                            $validator->errors()->add($key, "{$label} يجب أن تكون داخل سوريا.");

                            break;
                        }
                    }
                }
            },
        ];
    }

    /**
     * @return array{0: float, 1: float}
     */
    public function point(string $key): array
    {
        [$latitude, $longitude] = array_map('floatval', explode(',', (string) $this->input($key)));

        return [$latitude, $longitude];
    }
}
