<?php

namespace App\Http\Requests\Provider;

use App\Rules\WeeklyHours;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Replaces the weekly opening hours (0 = Saturday … 6 = Friday); a day without hours is closed.
 */
class UpdateWorkingHoursRequest extends FormRequest
{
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
            'hours' => ['present', 'array', 'max:'.(7 * WeeklyHours::MAX_SHIFTS_PER_DAY), new WeeklyHours],
            'hours.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'hours.*.opens_at' => ['required', 'date_format:H:i'],
            'hours.*.closes_at' => ['required', 'date_format:H:i'],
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
