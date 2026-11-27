<?php

namespace App\Http\Requests\Admin;

use App\Models\ServiceTemplate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TemplateFieldOrderRequest extends FormRequest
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
        return [
            'field_ids' => ['required', 'array'],
            'field_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('template_fields', 'id')->where('template_id', $this->template()->id),
            ],
        ];
    }

    /**
     * The new order must list every field of the template exactly once.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (count((array) $this->input('field_ids', [])) !== $this->template()->fields()->count()) {
                    $validator->errors()->add('field_ids', 'يجب أن يتضمن الترتيب جميع حقول القالب.');
                }
            },
        ];
    }

    private function template(): ServiceTemplate
    {
        return $this->route('service_template');
    }
}
