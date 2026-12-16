<?php

namespace App\Http\Resources;

use App\Models\TransportMode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TransportMode
 */
class TransportModeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'price_per_km' => $this->price_per_km,
            'capacity' => $this->capacity,
        ];
    }
}
