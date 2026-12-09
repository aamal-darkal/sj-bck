<?php

namespace App\Http\Resources;

use App\Services\Distance\RoutePath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RoutePath
 */
class RouteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'geometry' => ['type' => 'LineString', 'coordinates' => $this->coordinates],
            'distance_km' => round($this->distanceKm, 2),
            'duration_minutes' => round($this->durationMinutes),
            'approximate' => $this->approximate,
        ];
    }
}
