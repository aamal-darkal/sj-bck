<?php

namespace App\Http\Resources;

use App\Models\GroupTripImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin GroupTripImage
 */
class GroupTripImageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => Storage::disk('uploads')->url($this->path),
            'author' => $this->author,
            'license' => $this->license,
            'license_url' => $this->license_url,
            'source_url' => $this->source_url,
            'sort_order' => $this->sort_order,
        ];
    }
}
