<?php

namespace App\Http\Resources;

use App\Models\ProviderProfile;
use App\Models\UserContact;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * What anyone may see of a provider: only the contacts marked public, never the account or booking settings.
 *
 * @mixin ProviderProfile
 */
class PublicProviderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'business_name' => $this->business_name,
            'main_image_url' => $this->main_image ? Storage::disk('uploads')->url($this->main_image) : null,
            'contacts' => $this->contacts
                ->where('is_public', true)
                ->map(fn (UserContact $contact): array => ['type' => $contact->type, 'value' => $contact->value])
                ->values(),
            'working_hours' => WorkingHourResource::collection($this->workingHours),
            'images' => ProviderImageResource::collection($this->images),
        ];
    }
}
