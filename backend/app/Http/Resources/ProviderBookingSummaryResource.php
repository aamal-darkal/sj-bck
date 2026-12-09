<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Booking counts of one provider, built by Provider\BookingSummaryController.
 */
class ProviderBookingSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'total' => $this->resource['total'],
            'by_status' => $this->resource['by_status'],
            'upcoming_confirmed' => $this->resource['upcoming_confirmed'],
            'last_30_days' => $this->resource['last_30_days'],
            'by_day' => $this->resource['by_day'],
        ];
    }
}
