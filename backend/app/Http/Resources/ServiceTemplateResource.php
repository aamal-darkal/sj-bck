<?php

namespace App\Http\Resources;

use App\Models\ServiceTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ServiceTemplate
 */
class ServiceTemplateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category_name' => $this->whenLoaded('category', fn () => $this->category->name),
            'sub_category_id' => $this->sub_category_id,
            'sub_category_name' => $this->whenLoaded('subCategory', fn () => $this->subCategory?->name),
            'name' => $this->name,
            'description' => $this->description,
            'requires_location' => $this->requires_location,
            'requires_treatment' => $this->when(
                $this->relationLoaded('category') && $this->category->relationLoaded('tripTypes'),
                fn () => $this->requiresTreatment(),
            ),
            'fields_count' => $this->whenCounted('fields'),
            'services_count' => $this->whenCounted('services'),
            'fields' => TemplateFieldResource::collection($this->whenLoaded('fields')),
        ];
    }
}
