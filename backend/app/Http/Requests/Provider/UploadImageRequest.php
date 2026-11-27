<?php

namespace App\Http\Requests\Provider;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * An uploaded profile image. The file content decides the type, not its name.
 */
class UploadImageRequest extends FormRequest
{
    public const GALLERY_LIMIT = 10;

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
            'image' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:min_width=200,min_height=200,max_width=6000,max_height=6000',
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $isGallery = $this->routeIs('provider.images.store');

                if ($isGallery && $this->user()->providerProfile->images()->count() >= self::GALLERY_LIMIT) {
                    $validator->errors()->add('image', 'يمكن إضافة '.self::GALLERY_LIMIT.' صور على الأكثر إلى المعرض.');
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
