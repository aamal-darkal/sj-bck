<?php

namespace App\Http\Requests\Admin;

use App\Models\ServiceTemplate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ServiceTemplateRequest extends FormRequest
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
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'sub_category_id' => [
                'nullable',
                'integer',
                Rule::exists('sub_categories', 'id')->where('category_id', $this->integer('category_id')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'requires_location' => ['required', 'boolean'],
        ];
    }

    /**
     * A template that services already use keeps its category and sub-category.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $template = $this->route('service_template');

                if (! $template instanceof ServiceTemplate || ! $template->isInUse()) {
                    return;
                }

                $movesCategory = $this->integer('category_id') !== $template->category_id;
                $movesSubCategory = ($this->input('sub_category_id') === null ? null : $this->integer('sub_category_id')) !== $template->sub_category_id;

                if ($movesCategory || $movesSubCategory) {
                    $validator->errors()->add('category_id', 'لا يمكن تغيير تصنيف قالب تستخدمه خدمات.');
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
            'category_id' => 'التصنيف الرئيسي',
            'sub_category_id' => 'التصنيف الفرعي',
            'name' => 'اسم القالب',
            'requires_location' => 'يتطلب موقعاً',
        ];
    }
}
