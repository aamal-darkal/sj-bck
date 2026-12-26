<?php

namespace App\Http\Resources;

use App\Models\Interest;
use App\Models\ProviderProfile;
use App\Models\PublicPlace;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PublicPlace|ProviderProfile
 */
class MapPointResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isPlace = $this->resource instanceof PublicPlace;

        return [
            'id' => $this->id,
            'type' => $isPlace ? 'place' : 'provider',
            'name' => $isPlace ? $this->name : $this->business_name,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'avg_rating' => $this->ratings_count > 0 ? number_format((float) $this->avg_rating, 2, '.', '') : null,
            'ratings_count' => (int) $this->ratings_count,
            'tags' => $isPlace
                ? $this->interests->take(3)->map(fn (Interest $interest): string => $interest->short_name)->values()
                : [$this->mainCategory->name],
        ];
    }
}
