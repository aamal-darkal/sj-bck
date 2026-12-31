<?php

namespace App\Http\Resources;

use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Plan
 */
class PlanResource extends JsonResource
{
    /**
     * @var array<string, mixed>|null
     */
    private ?array $cost = null;

    /**
     * @param  array<string, mixed>  $cost  the summary from the cost calculator
     */
    public function withCost(array $cost): static
    {
        $this->cost = $cost;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'trip_type' => $this->trip_type,
            'start_date' => $this->start_date->toDateString(),
            'duration_days' => $this->duration_days,
            'travellers' => $this->travellers,
            'budget' => $this->budget,
            'transport_mode_id' => $this->transport_mode_id,
            'transport_mode' => $this->whenLoaded('transportMode', fn () => $this->transportMode ? [
                'id' => $this->transportMode->id,
                'name' => $this->transportMode->name,
                'price_per_km' => $this->transportMode->price_per_km,
            ] : null),
            'anchor_service_id' => $this->anchor_service_id,
            'treatment_day' => $this->treatment_day,
            'has_booked_service' => $this->when($this->cost !== null, fn (): bool => $this->hasBookedService()),
            'anchor_service' => $this->whenLoaded('anchorService', fn () => $this->anchorService ? [
                'id' => $this->anchorService->id,
                'name' => $this->anchorService->name,
                'provider_name' => $this->anchorService->provider?->business_name,
                'pricing_unit' => $this->anchorService->pricing_unit,
                'price' => $this->anchorService->price,
                'treatment_phases' => TreatmentPhaseResource::collection($this->anchorService->treatmentPhases),
                'bookable' => $this->anchorService->relationLoaded('bookingConfig') ? $this->anchorService->isBookable() : null,
                'booking_fields' => $this->anchorService->relationLoaded('bookingConfig') ? $this->anchorService->bookingFields() : [],
            ] : null),
            'start_latitude' => $this->start_latitude,
            'start_longitude' => $this->start_longitude,
            'cost_min' => $this->cost_min,
            'cost_max' => $this->cost_max,
            'items' => PlanItemResource::collection($this->whenLoaded('items')),
            'commitments' => PlanCommitmentResource::collection($this->whenLoaded('commitments')),
            'cost' => $this->when($this->cost !== null, fn () => $this->cost),
        ];
    }
}
