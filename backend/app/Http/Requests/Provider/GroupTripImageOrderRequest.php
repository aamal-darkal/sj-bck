<?php

namespace App\Http\Requests\Provider;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The new order must list every photo of the trip exactly once.
 */
class GroupTripImageOrderRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manage', $this->route('trip'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'image_ids' => ['required', 'array'],
            'image_ids.*' => ['integer', 'distinct', Rule::exists('group_trip_images', 'id')->where('trip_id', $this->route('trip')->id)],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (count((array) $this->input('image_ids', [])) !== $this->route('trip')->images()->count()) {
                    $validator->errors()->add('image_ids', 'يجب أن يتضمن الترتيب جميع صور الرحلة.');
                }
            },
        ];
    }
}
