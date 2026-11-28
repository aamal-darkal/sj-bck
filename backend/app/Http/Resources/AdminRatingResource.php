<?php

namespace App\Http\Resources;

use App\Models\Rating;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Rating
 */
class AdminRatingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'stars' => $this->stars,
            'comment' => $this->comment,
            'is_hidden' => $this->isHidden(),
            'hidden_at' => $this->hidden_at,
            'hidden_by_name' => $this->whenLoaded('hiddenBy', fn () => $this->hiddenBy?->name),
            'user' => $this->whenLoaded('user', fn () => ['id' => $this->user->id, 'name' => $this->user->name]),
            'target' => $this->place_id !== null
                ? ['type' => 'place', 'id' => $this->place_id, 'name' => $this->place?->name]
                : [
                    'type' => 'service',
                    'id' => $this->service_id,
                    'name' => $this->service?->name,
                    'provider_name' => $this->service?->provider?->business_name,
                ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
