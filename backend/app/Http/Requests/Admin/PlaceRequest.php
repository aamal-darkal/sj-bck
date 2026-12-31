<?php

namespace App\Http\Requests\Admin;

use App\Enums\ActivityLevel;
use App\Rules\WeeklyHours;
use App\Rules\WithinSyria;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creates or edits a public place. Weekly hours are required unless the place is always open.
 */
class PlaceRequest extends FormRequest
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
        $whenScheduled = 'exclude_if:is_always_open,true';

        return [
            'governorate_id' => ['required', 'integer', 'exists:governorates,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('public_places', 'name')->where('governorate_id', $this->integer('governorate_id'))->ignore($this->route('place')),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'latitude' => ['required', 'numeric', new WithinSyria('latitude')],
            'longitude' => ['required', 'numeric', new WithinSyria('longitude')],
            'is_always_open' => ['required', 'boolean'],
            'hours' => [$whenScheduled, 'required', 'array', 'min:1', 'max:'.(7 * WeeklyHours::MAX_SHIFTS_PER_DAY), new WeeklyHours],
            'hours.*.day_of_week' => [$whenScheduled, 'required', 'integer', 'between:0,6'],
            'hours.*.opens_at' => [$whenScheduled, 'required', 'date_format:H:i'],
            'hours.*.closes_at' => [$whenScheduled, 'required', 'date_format:H:i'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'activity_level' => ['required', Rule::enum(ActivityLevel::class)],
            'entry_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999.99'],
            'is_outdoor' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'interest_ids' => ['nullable', 'array'],
            'interest_ids.*' => ['integer', 'distinct', Rule::exists('interests', 'id')->where('is_active', true)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['hours.required' => 'حدد ساعات العمل أو اختر أن المكان مفتوح دائماً.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'governorate_id' => 'المحافظة',
            'name' => 'اسم المكان',
            'is_always_open' => 'مفتوح دائماً',
            'hours' => 'ساعات العمل',
            'hours.*.day_of_week' => 'اليوم',
            'hours.*.opens_at' => 'وقت الفتح',
            'hours.*.closes_at' => 'وقت الإغلاق',
            'entry_price' => 'سعر الدخول',
            'is_outdoor' => 'في الهواء الطلق',
            'is_active' => 'التفعيل',
        ];
    }
}
