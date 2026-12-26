<?php

namespace App\Http\Resources;

use App\Models\ProviderProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin ProviderProfile
 */
class ProviderProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'main_category_id' => $this->main_category_id,
            'main_category_name' => $this->whenLoaded('mainCategory', fn () => $this->mainCategory->name),
            'business_name' => $this->business_name,
            'description' => $this->description,
            'governorate_id' => $this->governorate_id,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'main_image_url' => $this->main_image ? Storage::disk('uploads')->url($this->main_image) : null,
            'account_status' => $this->account_status,
            'review_note' => $this->review_note,
            'sub_category_ids' => $this->whenLoaded('subCategories', fn () => $this->subCategories->pluck('id')),
            'interest_ids' => $this->whenLoaded('interests', fn () => $this->interests->pluck('id')),
            'contacts' => UserContactResource::collection($this->whenLoaded('contacts')),
            'working_hours' => WorkingHourResource::collection($this->whenLoaded('workingHours')),
            'images' => ProviderImageResource::collection($this->whenLoaded('images')),
            'user' => UserResource::make($this->whenLoaded('user')),
        ];
    }
}
