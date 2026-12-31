<?php

namespace App\Http\Resources;

use App\Models\Interest;
use App\Models\PublicPlace;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin PublicPlace
 */
class PlaceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'governorate_id' => $this->governorate_id,
            'governorate_name' => $this->whenLoaded('governorate', fn () => $this->governorate->name),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'is_always_open' => $this->is_always_open,
            'estimated_duration_minutes' => $this->estimated_duration_minutes,
            'activity_level' => $this->activity_level?->value,
            'entry_price' => $this->entry_price,
            'is_outdoor' => $this->is_outdoor,
            'avg_rating' => $this->ratings_count > 0 ? $this->avg_rating : null,
            'ratings_count' => $this->ratings_count,
            'is_active' => $this->is_active,
            'main_image_url' => $this->main_image ? Storage::disk('uploads')->url($this->main_image) : null,
            'distance_km' => $this->whenHas('distance_sq', fn () => round(sqrt((float) $this->distance_sq), 1)),
            'interests' => $this->whenLoaded('interests', fn () => $this->interests->map(fn (Interest $interest): array => [
                'id' => $interest->id,
                'short_name' => $interest->short_name,
            ])),
            'working_hours' => WorkingHourResource::collection($this->whenLoaded('workingHours')),
            'images' => PlaceImageResource::collection($this->whenLoaded('images')),
        ];
    }
}
