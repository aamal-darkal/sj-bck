<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A booking as the admin follows it up: why it needs attention, how old it is and the last delivery error.
 * The provider's phone is its primary one (or its first), whether or not it is public; the controller loads the
 * provider's account and phone contacts, so this resource never queries them itself.
 *
 * @mixin Booking
 */
class AdminBookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->attentionKind(),
            'status' => $this->status,
            'age_hours' => intdiv(max(0, now()->getTimestamp() - $this->created_at->getTimestamp()), 3600),
            'service' => $this->whenLoaded('service', fn () => ['id' => $this->service->id, 'name' => $this->service->name]),
            'provider' => $this->whenLoaded('service', fn () => [
                'id' => $this->service->provider_id,
                'name' => $this->service->provider?->business_name,
                'email' => $this->service->provider?->user?->email,
                'phone' => $this->service->provider?->contacts->first()?->value,
            ]),
            'customer' => $this->whenLoaded('user', fn () => ['name' => $this->user->name, 'email' => $this->user->email]),
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'persons' => $this->persons,
            'quoted_price' => $this->quoted_price,
            'external_reference' => $this->external_reference,
            'attempt_count' => $this->attempt_count,
            'last_error' => $this->last_error,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
