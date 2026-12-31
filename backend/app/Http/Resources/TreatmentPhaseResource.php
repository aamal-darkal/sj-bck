<?php

namespace App\Http\Resources;

use App\Models\TreatmentPhase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TreatmentPhase
 */
class TreatmentPhaseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'days' => $this->days,
            'max_activity' => $this->max_activity?->value,
        ];
    }
}
