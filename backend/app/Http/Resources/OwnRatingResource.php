<?php

namespace App\Http\Resources;

use App\Models\Rating;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The tourist's own rating: the comment stays visible to its author, with a flag when an admin hid it.
 *
 * @mixin Rating
 */
class OwnRatingResource extends JsonResource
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
            'hidden_by_admin' => $this->isHidden(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
