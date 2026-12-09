<?php

namespace App\Http\Resources;

use App\Models\Interest;
use App\Models\PublicPlace;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PublicPlace|Service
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
            'type' => $isPlace ? 'place' : 'service',
            'name' => $this->name,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'avg_rating' => $this->ratings_count > 0 ? $this->avg_rating : null,
            'ratings_count' => $this->ratings_count,
            'tags' => $isPlace
                ? $this->interests->take(3)->map(fn (Interest $interest): string => $interest->short_name)->values()
                : array_values(array_filter([$this->template->name, $this->provider->business_name])),
        ];
    }
}
