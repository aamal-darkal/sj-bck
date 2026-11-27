<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A latitude or longitude inside Syria's bounding box; catches typos such as swapped coordinates.
 */
class WithinSyria implements ValidationRule
{
    /**
     * @var array{latitude: array{0: float, 1: float}, longitude: array{0: float, 1: float}}
     */
    public const BOUNDS = [
        'latitude' => [32.0, 37.5],
        'longitude' => [35.5, 42.5],
    ];

    /**
     * @param  'latitude'|'longitude'  $axis
     */
    public function __construct(private string $axis) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }

        [$min, $max] = self::BOUNDS[$this->axis];

        if ($value < $min || $value > $max) {
            $label = $this->axis === 'latitude' ? 'خط العرض' : 'خط الطول';
            $fail("يجب أن يكون الموقع داخل سوريا: {$label} بين {$min} و{$max}.");
        }
    }
}
