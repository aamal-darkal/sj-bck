<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cancelProblem = $this->cancellationProblem();

        return [
            'id' => $this->id,
            'status' => $this->status,
            'service' => $this->whenLoaded('service', fn () => [
                'id' => $this->service->id,
                'name' => $this->service->name,
                'provider_name' => $this->service->provider?->business_name,
                'pricing_unit' => $this->service->pricing_unit,
            ]),
            'plan_item_id' => $this->plan_item_id,
            'group_trip_id' => $this->group_trip_id,
            'plan_id' => $this->whenLoaded('planItem', fn () => $this->planItem?->plan_id),
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'persons' => $this->persons,
            'quoted_price' => $this->quoted_price,
            'external_reference' => $this->external_reference,
            'polling_stopped' => in_array($this->status, Booking::POLLED, true) && $this->next_poll_at === null && $this->hasEnded(),
            'can_cancel' => $cancelProblem === null,
            'cancel_blocked_reason' => $cancelProblem,
            'customer' => $this->whenLoaded('user', fn () => ['name' => $this->user->name, 'email' => $this->user->email]),
            'history' => $this->whenLoaded('statusHistory', fn () => $this->statusHistory->map(fn ($entry): array => [
                'from_status' => $entry->from_status,
                'to_status' => $entry->to_status,
                'source' => $entry->source,
                'created_at' => $entry->created_at?->toIso8601String(),
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
