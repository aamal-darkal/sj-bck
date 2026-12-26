<?php

namespace App\Http\Requests\Provider;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class GroupTripImageRequest extends FormRequest
{
    public const LIMIT = 10;

    public function authorize(): Response
    {
        return Gate::inspect('manage', $this->route('trip'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['image' => UploadImageRequest::IMAGE_RULES];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->route('trip')->images()->count() >= self::LIMIT) {
                    $validator->errors()->add('image', 'يمكن إضافة '.self::LIMIT.' صور على الأكثر إلى الرحلة.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['image' => 'الصورة'];
    }
}
