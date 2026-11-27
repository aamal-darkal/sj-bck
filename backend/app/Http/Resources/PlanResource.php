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
            'start_latitude' => $this->start_latitude,
            'start_longitude' => $this->start_longitude,
            'cost_min' => $this->cost_min,
            'cost_max' => $this->cost_max,
            'items' => PlanItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
