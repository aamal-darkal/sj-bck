<?php

namespace App\Http\Resources;

use App\Models\ServiceBookingConfig;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ServiceBookingConfig
 */
class BookingConfigResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $extra = array_diff_key($this->response_schema ?? [], array_flip(['reference', 'status']));

        return [
            'create_path' => $this->create_path,
            'http_method' => $this->http_method,
            'request_fields' => array_keys($this->request_schema ?? []),
            'response_fields' => collect($extra)->map(fn (string $type, string $name): array => ['name' => $name, 'type' => $type])->values(),
            'booking_fields' => $this->booking_fields ?? [],
        ];
    }
}
