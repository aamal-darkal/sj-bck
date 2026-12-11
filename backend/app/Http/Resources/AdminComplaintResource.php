<?php

namespace App\Http\Resources;

use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Complaint
 */
class AdminComplaintResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type(),
            'user' => $this->whenLoaded('user', fn () => ['id' => $this->user->id, 'name' => $this->user->name, 'email' => $this->user->email]),
            'service' => $this->whenLoaded('service', fn () => [
                'id' => $this->service->id,
                'name' => $this->service->name,
                'is_visible' => $this->service->is_visible,
            ]),
            'provider' => $this->whenLoaded('provider', fn () => [
                'id' => $this->provider->id,
                'user_id' => $this->provider->user_id,
                'email' => $this->provider->user->email,
                'name' => $this->provider->business_name,
                'account_status' => $this->provider->account_status,
            ]),
            'reason' => $this->whenLoaded('reason', fn () => ['id' => $this->reason->id, 'label' => $this->reason->label]),
            'text' => $this->text,
            'status' => $this->status,
            'admin_note' => $this->admin_note,
            'handled_by_name' => $this->whenLoaded('handler', fn () => $this->handler?->name),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
