<?php

namespace App\Http\Resources;

use App\Models\ProviderProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * A provider as tourists browse it; the details and services come with a single provider only.
 *
 * @mixin ProviderProfile
 */
class ProviderCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'business_name' => $this->business_name,
            'description' => $this->description,
            'main_image_url' => $this->main_image ? Storage::disk('uploads')->url($this->main_image) : null,
            'category_name' => $this->mainCategory->name,
            'governorate_name' => $this->governorate?->name,
            'avg_rating' => $this->avg_rating === null ? null : number_format((float) $this->avg_rating, 2, '.', ''),
            'ratings_count' => (int) $this->ratings_count,
            'services_count' => (int) $this->visible_services_count,
            'details' => $this->when($this->relationLoaded('contacts'), fn () => PublicProviderResource::make($this->resource)),
            'services' => ServiceResource::collection($this->whenLoaded('visibleServices')),
        ];
    }
}
