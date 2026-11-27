<?php

namespace App\Http\Requests\Provider;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ImageOrderRequest extends FormRequest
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
            'image_ids' => ['required', 'array'],
            'image_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('provider_images', 'id')->where('provider_id', $this->user()->providerProfile->id),
            ],
        ];
    }

    /**
     * The new order must list every gallery image exactly once.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (count((array) $this->input('image_ids', [])) !== $this->user()->providerProfile->images()->count()) {
                    $validator->errors()->add('image_ids', 'يجب أن يتضمن الترتيب جميع صور المعرض.');
                }
            },
        ];
    }
}
