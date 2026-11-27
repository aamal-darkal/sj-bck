<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Provider\UploadImageRequest;
use App\Models\PublicPlace;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Uploads a place image (store) or edits its credits (update). Author and license are always required;
 * the source page is optional for the team's own photos.
 */
class PlaceImageRequest extends FormRequest
{
    public const GALLERY_LIMIT = 10;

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
            ...($this->isUpload() ? ['image' => UploadImageRequest::IMAGE_RULES] : []),
            'author' => ['required', 'string', 'max:255'],
            'license' => ['required', 'string', 'max:100'],
            'license_url' => ['nullable', 'url', 'max:2048'],
            'source_url' => ['nullable', 'url', 'max:2048'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $place = $this->route('place');

                if ($this->isUpload() && $place instanceof PublicPlace && $place->images()->count() >= self::GALLERY_LIMIT) {
                    $validator->errors()->add('image', 'يمكن إضافة '.self::GALLERY_LIMIT.' صور على الأكثر للمكان.');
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
            'image' => 'الصورة',
            'author' => 'صاحب الصورة',
            'license' => 'الترخيص',
            'license_url' => 'رابط الترخيص',
            'source_url' => 'رابط المصدر',
        ];
    }

    private function isUpload(): bool
    {
        return $this->routeIs('admin.places.images.store');
    }
}
