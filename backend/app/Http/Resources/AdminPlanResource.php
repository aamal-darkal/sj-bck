<?php

namespace App\Http\Resources;

use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A plan in the admin's list. The title, budget, appointments and chosen services stay private to the tourist.
 *
 * @mixin Plan
 */
class AdminPlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'owner' => ['name' => $this->user->name, 'email' => $this->user->email],
            'trip_type' => $this->trip_type,
            'start_date' => $this->start_date->toDateString(),
            'duration_days' => $this->duration_days,
            'travellers' => $this->travellers,
            'items_count' => $this->items_count,
            'bookings_count' => $this->bookings_count,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
