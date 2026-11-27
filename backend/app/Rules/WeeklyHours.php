<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\ValidatorAwareRule;
use Illuminate\Validation\Validator;

/**
 * A list of weekly shifts ({day_of_week, opens_at, closes_at}, 0 = Saturday … 6 = Friday):
 * each shift closes after it opens, and a day has at most two shifts that do not overlap.
 * Errors are reported on the row ("hours.N.field") so forms can mark the exact shift.
 */
class WeeklyHours implements ValidationRule, ValidatorAwareRule
{
    public const MAX_SHIFTS_PER_DAY = 2;

    private Validator $validator;

    public function setValidator(Validator $validator): static
    {
        $this->validator = $validator;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $byDay = [];

        foreach ((array) $value as $index => $shift) {
            if (! $this->isWellFormed($shift)) {
                continue;
            }

            if ($shift['closes_at'] <= $shift['opens_at']) {
                $this->validator->errors()->add("{$attribute}.{$index}.closes_at", 'يجب أن يكون وقت الإغلاق بعد وقت الفتح.');

                continue;
            }

            $day = (int) $shift['day_of_week'];

            foreach ($byDay[$day] ?? [] as $other) {
                if ($shift['opens_at'] < $other['closes_at'] && $other['opens_at'] < $shift['closes_at']) {
                    $this->validator->errors()->add("{$attribute}.{$index}.opens_at", 'تتداخل هذه الفترة مع فترة أخرى في اليوم نفسه.');
                }
            }

            $byDay[$day][] = $shift;

            if (count($byDay[$day]) > self::MAX_SHIFTS_PER_DAY) {
                $this->validator->errors()->add("{$attribute}.{$index}.day_of_week", 'يمكن إضافة فترتين على الأكثر في اليوم.');
            }
        }
    }

    /**
     * Rows with a bad day or time are left to the field rules.
     */
    private function isWellFormed(mixed $shift): bool
    {
        return is_array($shift)
            && is_numeric($shift['day_of_week'] ?? null)
            && preg_match('/^\d{2}:\d{2}$/', (string) ($shift['opens_at'] ?? ''))
            && preg_match('/^\d{2}:\d{2}$/', (string) ($shift['closes_at'] ?? ''));
    }
}
