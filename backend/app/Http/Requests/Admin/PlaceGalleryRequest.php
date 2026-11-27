<?php

namespace App\Http\Requests\Admin;

use App\Models\PublicPlace;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Reorders a place's images (image_ids, every image once) or picks its main image (image_id).
 */
class PlaceGalleryRequest extends FormRequest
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
        $ownImage = Rule::exists('place_images', 'id')->where('place_id', $this->place()->id);

        return $this->routeIs('admin.places.main-image.update')
            ? ['image_id' => ['required', 'integer', $ownImage]]
            : ['image_ids' => ['required', 'array'], 'image_ids.*' => ['integer', 'distinct', $ownImage]];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->has('image_ids') && count((array) $this->input('image_ids')) !== $this->place()->images()->count()) {
                    $validator->errors()->add('image_ids', 'يجب أن يتضمن الترتيب جميع صور المكان.');
                }
            },
        ];
    }

    private function place(): PublicPlace
    {
        return $this->route('place');
    }
}
