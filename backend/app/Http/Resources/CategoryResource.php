<?php

namespace App\Http\Resources;

use App\Models\Category;
use App\Models\CategoryTripType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'offers_group_trips' => $this->offers_group_trips,
            'trip_types' => $this->whenLoaded('tripTypes', fn () => $this->tripTypes->map(fn (CategoryTripType $tripType): array => [
                'trip_type' => $tripType->trip_type,
                'is_anchor' => $tripType->is_anchor,
            ])),
            'sub_categories' => SubCategoryResource::collection($this->whenLoaded('subCategories')),
        ];
    }
}
