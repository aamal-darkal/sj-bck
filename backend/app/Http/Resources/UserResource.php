<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'is_main_admin' => $this->isMainAdmin(),
            'status' => $this->status,
            'email_verified' => $this->hasVerifiedEmail(),
            'provider' => ProviderProfileResource::make($this->whenLoaded('providerProfile')),
        ];
    }
}
