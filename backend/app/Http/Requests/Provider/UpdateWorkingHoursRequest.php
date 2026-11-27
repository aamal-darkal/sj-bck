<?php

namespace App\Http\Requests\Provider;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * Replaces the weekly opening hours (0 = Saturday … 6 = Friday); a day without hours is closed.
 */
class UpdateWorkingHoursRequest extends FormRequest
{
    private const MAX_SHIFTS_PER_DAY = 2;

    public function authorize(): Response
    {
        return Gate::inspect('edit', $this->user()->providerProfile);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'hours' => ['present', 'array', 'max:'.(7 * self::MAX_SHIFTS_PER_DAY)],
            'hours.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'hours.*.opens_at' => ['required', 'date_format:H:i'],
            'hours.*.closes_at' => ['required', 'date_format:H:i'],
        ];
    }

    /**
     * Each shift closes after it opens; a day has at most two shifts and they do not overlap.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $byDay = [];

                foreach ((array) $this->input('hours') as $index => $shift) {
                    if ($shift['closes_at'] <= $shift['opens_at']) {
                        $validator->errors()->add("hours.{$index}.closes_at", 'يجب أن يكون وقت الإغلاق بعد وقت الفتح.');

                        continue;
                    }

                    foreach ($byDay[$shift['day_of_week']] ?? [] as $other) {
                        if ($shift['opens_at'] < $other['closes_at'] && $other['opens_at'] < $shift['closes_at']) {
                            $validator->errors()->add("hours.{$index}.opens_at", 'تتداخل هذه الفترة مع فترة أخرى في اليوم نفسه.');
                        }
                    }

                    $byDay[$shift['day_of_week']][] = $shift;

                    if (count($byDay[$shift['day_of_week']]) > self::MAX_SHIFTS_PER_DAY) {
                        $validator->errors()->add("hours.{$index}.day_of_week", 'يمكن إضافة فترتين على الأكثر في اليوم.');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'hours' => 'ساعات العمل',
            'hours.*.day_of_week' => 'اليوم',
            'hours.*.opens_at' => 'وقت الفتح',
            'hours.*.closes_at' => 'وقت الإغلاق',
        ];
    }
}
