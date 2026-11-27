<?php

namespace App\Http\Requests\Plans;

use App\Models\Plan;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class AnchorServicesRequest extends FormRequest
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
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->plan()->allowsAnchor()) {
                    $validator->errors()->add('trip_type', 'الخدمة الأساسية متاحة للرحلات العلاجية والتعليمية فقط.');
                }
            },
        ];
    }

    public function plan(): Plan
    {
        return $this->route('plan');
    }
}
