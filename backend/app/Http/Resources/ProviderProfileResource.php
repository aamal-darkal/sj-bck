<?php

namespace App\Http\Resources;

use App\Models\ProviderProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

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
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'account_status' => $this->account_status,
            'review_note' => $this->review_note,
            'sub_category_ids' => $this->whenLoaded('subCategories', fn () => $this->subCategories->pluck('id')),
            'user' => UserResource::make($this->whenLoaded('user')),
        ];
    }
}
