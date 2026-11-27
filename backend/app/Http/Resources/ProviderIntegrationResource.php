<?php

namespace App\Http\Resources;

use App\Models\ProviderIntegration;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The provider's integration settings. The token is never returned; has_token says whether one is saved.
 *
 * @mixin ProviderIntegration
 */
class ProviderIntegrationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'base_url' => $this->base_url,
            'status_path' => $this->status_path,
            'status_method' => $this->status_method,
            'cancel_path' => $this->cancel_path,
            'cancel_method' => $this->cancel_method,
            'has_token' => filled($this->getRawOriginal('auth_token')),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
