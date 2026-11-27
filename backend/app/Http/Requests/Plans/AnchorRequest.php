<?php

namespace App\Http\Requests\Plans;

use App\Models\Plan;
use App\Models\Service;
use App\Services\PlanCommitments;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * Sets the service a medical or educational trip is built around: a visible service whose category is an anchor
 * for the plan's trip type. A medical trip also needs the day its treatment starts, one on which the service takes
 * patients.
 */
class AnchorRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manage', $this->plan());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'service_id' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                if (! $this->plan()->allowsAnchor()) {
                    $fail('الخدمة الأساسية متاحة للرحلات العلاجية والتعليمية فقط.');
                } elseif (! Service::query()->publiclyVisible()->anchorFor($this->plan()->trip_type)->whereKey($value)->exists()) {
                    $fail('هذه الخدمة لا تصلح خدمةً أساسية لهذا النوع من الرحلات.');
                }
            }],
            'treatment_day' => $this->plan()->trip_type === 'medical'
                ? ['required', 'integer', 'min:1', 'max:'.$this->plan()->duration_days]
                : ['exclude'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->plan()->trip_type !== 'medical') {
                    return;
                }

                $days = app(PlanCommitments::class)->availableDays($this->plan(), Service::findOrFail($this->integer('service_id')));

                if ($days === []) {
                    $validator->errors()->add('treatment_day', 'لا مواعيد متاحة لهذه الخدمة ضمن تواريخ رحلتك. غيّر تواريخ الخطة أو اختر خدمة أخرى.');
                } elseif ($days !== null && ! in_array($this->integer('treatment_day'), $days, true)) {
                    $validator->errors()->add('treatment_day', 'لا موعد متاحاً في هذا اليوم. الأيام المتاحة ضمن رحلتك: '.implode('، ', $days).'.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['service_id' => 'الخدمة الأساسية', 'treatment_day' => 'يوم بدء العلاج'];
    }

    public function plan(): Plan
    {
        return $this->route('plan');
    }
}
