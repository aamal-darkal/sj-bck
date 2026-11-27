<?php

namespace App\Models;

use Database\Factories\PlanCommitmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A fixed appointment or class within one plan day. "service" commitments are copied from the anchor service's
 * commitment periods and change only with the anchor; "manual" ones are added by the tourist.
 */
#[Fillable(['plan_id', 'service_id', 'kind', 'source', 'start_at', 'end_at', 'title'])]
class PlanCommitment extends Model
{
    /** @use HasFactory<PlanCommitmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_at' => 'immutable_datetime',
            'end_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function isManual(): bool
    {
        return $this->source === 'manual';
    }

    /**
     * The plan day this commitment falls on (day 1 is the start date).
     */
    public function dayNo(Plan $plan): int
    {
        return (int) $plan->start_date->diffInDays($this->start_at->startOfDay()) + 1;
    }

    public function startTime(): string
    {
        return $this->start_at->format('H:i');
    }

    public function endTime(): string
    {
        return $this->end_at->format('H:i');
    }
}
