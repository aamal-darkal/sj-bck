<?php

namespace App\Http\Requests\Plans;

use App\Models\Plan;
use App\Models\Service;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Sets the service a medical or educational trip is built around: a visible service whose category is an anchor
 * for the plan's trip type.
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
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['service_id' => 'الخدمة الأساسية'];
    }

    public function plan(): Plan
    {
        return $this->route('plan');
    }
}
