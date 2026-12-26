<?php

namespace App\Http\Resources;

use App\Models\GroupTrip;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GroupTrip
 */
class GroupTripResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'program' => $this->program,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'price' => $this->price,
            'capacity' => $this->capacity,
            'registered_persons' => $this->registeredPersons(),
            'seats_left' => $this->seatsLeft(),
            'status' => $this->currentStatus(),
            'has_started' => $this->hasStarted(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $this->cancellation_reason,
            'images' => GroupTripImageResource::collection($this->whenLoaded('images')),
            'provider' => $this->whenLoaded('provider', fn () => [
                'id' => $this->provider->id,
                'business_name' => $this->provider->business_name,
            ]),
        ];
    }
}
