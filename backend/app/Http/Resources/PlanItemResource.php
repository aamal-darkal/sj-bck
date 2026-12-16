<?php

namespace App\Http\Resources;

use App\Models\PlanItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PlanItem
 */
class PlanItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_type' => $this->item_type,
            'day_no' => $this->day_no,
            'end_day_no' => $this->end_day_no,
            'sort_order' => $this->sort_order,
            'start_time' => substr($this->start_time, 0, 5),
            'end_time' => substr($this->end_time, 0, 5),
            'place' => $this->whenLoaded('place', fn () => $this->place ? [
                'id' => $this->place->id,
                'name' => $this->place->name,
                'latitude' => $this->place->latitude,
                'longitude' => $this->place->longitude,
            ] : null),
            'service' => $this->whenLoaded('service', fn () => $this->service ? [
                'id' => $this->service->id,
                'name' => $this->service->name,
                'provider_name' => $this->service->provider?->business_name,
                'latitude' => $this->service->latitude,
                'longitude' => $this->service->longitude,
                'pricing_unit' => $this->service->pricing_unit,
                'price' => $this->service->price,
                'bookable' => $this->service->relationLoaded('bookingConfig') ? $this->service->isBookable() : null,
                'booking_fields' => $this->service->relationLoaded('bookingConfig') ? $this->service->bookingFields() : [],
            ] : null),
            'booking' => $this->whenLoaded('activeBooking', fn () => $this->activeBooking ? [
                'id' => $this->activeBooking->id,
                'status' => $this->activeBooking->status,
            ] : null),
            'distance_km_from_prev' => $this->distance_km_from_prev,
            'transport_cost' => $this->transport_cost,
            'item_cost' => $this->item_cost,
        ];
    }
}
