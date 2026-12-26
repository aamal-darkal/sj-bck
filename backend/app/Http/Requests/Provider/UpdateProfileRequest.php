<?php

namespace App\Http\Requests\Provider;

use App\Models\ProviderProfile;
use App\Models\SubCategory;
use App\Rules\WithinSyria;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('edit', $this->profile());
    }

    /**
     * The main category is fixed; sub-categories must belong to it.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'governorate_id' => ['nullable', 'required_if_accepted:apply_governorate_to_services', 'integer', 'exists:governorates,id'],
            'apply_governorate_to_services' => ['nullable', 'boolean'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', new WithinSyria('latitude')],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', new WithinSyria('longitude')],
            'sub_category_ids' => ['nullable', 'array'],
            'sub_category_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('sub_categories', 'id')->where('category_id', $this->profile()->main_category_id),
            ],
            'interest_ids' => ['nullable', 'array'],
            'interest_ids.*' => ['integer', 'distinct', Rule::exists('interests', 'id')->where('is_active', true)],
        ];
    }

    /**
     * A sub-category stays while services use a template made for it.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $kept = array_map('intval', (array) $this->input('sub_category_ids', []));
                $removed = $this->profile()->subCategories()->pluck('sub_categories.id')->diff($kept);

                if ($removed->isEmpty()) {
                    return;
                }

                $inUse = SubCategory::query()
                    ->whereIn('id', $removed)
                    ->whereHas('serviceTemplates.services', fn ($query) => $query->where('provider_id', $this->profile()->id))
                    ->pluck('name');

                if ($inUse->isNotEmpty()) {
                    $validator->errors()->add('sub_category_ids', 'لا يمكن إزالة تصنيفات فرعية تستخدمها خدماتك: '.$inUse->implode('، '));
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
            'business_name' => 'اسم المنشأة',
            'description' => 'الوصف',
            'governorate_id' => 'المحافظة',
        ];
    }

    public function profile(): ProviderProfile
    {
        return $this->user()->providerProfile;
    }
}
