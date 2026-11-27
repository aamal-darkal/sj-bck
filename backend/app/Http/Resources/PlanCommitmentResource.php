<?php

namespace App\Http\Resources;

use App\Models\PlanCommitment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PlanCommitment
 */
class PlanCommitmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'kind' => $this->kind,
            'source' => $this->source,
            'service_id' => $this->service_id,
            'day_no' => $this->dayNo($this->plan),
            'date' => $this->start_at->toDateString(),
            'start_time' => $this->startTime(),
            'end_time' => $this->endTime(),
        ];
    }
}
