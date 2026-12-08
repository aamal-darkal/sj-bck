<?php

namespace App\Http\Resources;

use App\Models\GroupTripRegistration;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A registrant as the office that owns the trip sees them.
 *
 * @mixin GroupTripRegistration
 */
class GroupTripRegistrantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $phones = $this->user->contacts->where('type', 'phone');

        return [
            'id' => $this->id,
            'name' => $this->user->name,
            'email' => $this->user->email,
            'phone' => ($phones->firstWhere('is_primary', true) ?? $phones->first())?->value,
            'persons' => $this->persons,
            'price_per_person' => $this->price_per_person,
            'total_price' => $this->totalPrice(),
            'registered_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
