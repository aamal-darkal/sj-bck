<?php

namespace App\Http\Requests\Admin;

use App\Models\ServiceTemplate;
use App\Models\TemplateField;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TemplateFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Options are kept only for select fields; other types ignore them.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'field_key' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('template_fields', 'field_key')->where('template_id', $this->template()->id)->ignore($this->field()),
            ],
            'label' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'data_type' => ['required', Rule::in(TemplateField::DATA_TYPES)],
            'is_required' => ['required', 'boolean'],
            'options' => ['exclude_unless:data_type,select', 'required', 'array', 'min:1'],
            'options.*' => ['exclude_unless:data_type,select', 'required', 'string', 'max:255', 'distinct'],
        ];
    }

    /**
     * A field that services have filled in keeps its key, its type and the options they chose.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $field = $this->field();

                if (! $field || ! $field->isInUse()) {
                    return;
                }

                if ($this->input('field_key') !== $field->field_key) {
                    $validator->errors()->add('field_key', 'لا يمكن تغيير مفتاح حقل أدخلت الخدمات قيماً له.');
                }

                if ($this->input('data_type') !== $field->data_type) {
                    $validator->errors()->add('data_type', 'لا يمكن تغيير نوع حقل أدخلت الخدمات قيماً له.');

                    return;
                }

                if ($field->data_type === 'select') {
                    $removed = $field->usedValues()->diff((array) $this->input('options', []));

                    if ($removed->isNotEmpty()) {
                        $validator->errors()->add('options', 'لا يمكن حذف خيارات تستخدمها خدمات: '.$removed->implode('، '));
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
            'field_key' => 'مفتاح الحقل',
            'label' => 'عنوان الحقل',
            'data_type' => 'نوع البيانات',
            'is_required' => 'إلزامي',
            'options' => 'الخيارات',
            'options.*' => 'الخيار',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'field_key.regex' => 'يجب أن يبدأ مفتاح الحقل بحرف لاتيني صغير ويتكون من أحرف لاتينية صغيرة وأرقام وشرطة سفلية فقط.',
        ];
    }

    private function field(): ?TemplateField
    {
        return $this->route('template_field');
    }

    private function template(): ServiceTemplate
    {
        return $this->route('service_template') ?? $this->field()->template;
    }
}
