<?php

namespace App\Http\Resources;

use App\Models\Service;
use App\Services\ServiceFieldValueService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Service
 */
class ServiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'template_id' => $this->template_id,
            'template_name' => $this->whenLoaded('template', fn () => $this->template->name),
            'category_id' => $this->whenLoaded('template', fn () => $this->template->category_id),
            'provider_name' => $this->whenLoaded('provider', fn () => $this->provider->business_name),
            'provider' => $this->when(
                $this->relationLoaded('provider') && $this->provider->relationLoaded('contacts'),
                fn () => PublicProviderResource::make($this->provider),
            ),
            'distance_km' => $this->whenHas('distance_sq', fn () => round(sqrt((float) $this->distance_sq), 1)),
            'name' => $this->name,
            'price' => $this->price,
            'pricing_unit' => $this->pricing_unit,
            'governorate_id' => $this->governorate_id,
            'governorate_name' => $this->whenLoaded('governorate', fn () => $this->governorate?->name),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'estimated_duration_minutes' => $this->estimated_duration_minutes,
            'activity_level' => $this->activity_level?->value,
            'avg_rating' => $this->ratings_count > 0 ? $this->avg_rating : null,
            'ratings_count' => $this->ratings_count,
            'is_visible' => $this->is_visible,
            'bookable' => $this->when(
                $this->relationLoaded('bookingConfig') && $this->relationLoaded('provider') && $this->provider->relationLoaded('integration'),
                fn () => $this->isBookable(),
            ),
            'booking_fields' => $this->when(
                $this->relationLoaded('bookingConfig'),
                fn () => $this->bookingFields(),
            ),
            'is_in_use' => $this->whenHas('is_in_use', fn () => (bool) $this->is_in_use),
            'interest_ids' => $this->whenLoaded('interests', fn () => $this->interests->pluck('id')),
            'treatment_phases' => TreatmentPhaseResource::collection($this->whenLoaded('treatmentPhases')),
            'periods' => ServicePeriodResource::collection($this->whenLoaded('periods')),
            'details' => $this->when(
                $this->relationLoaded('fieldValues') && $this->relationLoaded('provider') && $this->provider->relationLoaded('contacts'),
                fn () => app(ServiceFieldValueService::class)->filled($this->resource),
            ),
            'values' => $this->when(
                $this->relationLoaded('fieldValues') && $this->relationLoaded('template'),
                fn () => app(ServiceFieldValueService::class)->present($this->resource),
            ),
        ];
    }
}
