<?php

namespace App\Http\Resources;

use App\Models\GroupTripRegistration;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GroupTripRegistration
 */
class GroupTripRegistrationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'trip_id' => $this->trip_id,
            'persons' => $this->persons,
            'price_per_person' => $this->price_per_person,
            'total_price' => $this->totalPrice(),
            'status' => $this->status,
            'registered_at' => $this->created_at?->toIso8601String(),
            'trip' => GroupTripResource::make($this->whenLoaded('trip')),
        ];
    }
}
