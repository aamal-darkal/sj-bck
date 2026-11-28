<?php

namespace App\Http\Resources;

use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Service
 */
class ServiceRatingSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'service_id' => $this->id,
            'service_name' => $this->name,
            'avg_rating' => $this->ratings_count > 0 ? $this->avg_rating : null,
            'ratings_count' => $this->ratings_count,
            'stars_distribution' => $this->stars_distribution,
        ];
    }
}
