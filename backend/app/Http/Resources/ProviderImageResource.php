<?php

namespace App\Http\Resources;

use App\Models\ProviderImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin ProviderImage
 */
class ProviderImageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => Storage::disk('uploads')->url($this->path),
            'sort_order' => $this->sort_order,
        ];
    }
}
