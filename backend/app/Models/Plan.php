<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'title', 'trip_type', 'start_date', 'duration_days', 'travellers', 'budget',
    'transport_mode_id', 'start_latitude', 'start_longitude', 'anchor_service_id', 'treatment_day', 'cost_min', 'cost_max', 'cost_summary', 'cost_calculated_at',
])]
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'budget' => 'decimal:2',
            'cost_min' => 'decimal:2',
            'cost_max' => 'decimal:2',
            'cost_summary' => 'array',
            'cost_calculated_at' => 'datetime',
            'start_latitude' => 'decimal:7',
            'start_longitude' => 'decimal:7',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<TransportMode, $this>
     */
    public function transportMode(): BelongsTo
    {
        return $this->belongsTo(TransportMode::class);
    }

    /**
     * The service a medical or educational trip is built around.
     *
     * @return BelongsTo<Service, $this>
     */
    public function anchorService(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'anchor_service_id');
    }

    /**
     * @return HasMany<PlanCommitment, $this>
     */
    public function commitments(): HasMany
    {
        return $this->hasMany(PlanCommitment::class)->chaperone()->orderBy('start_at')->orderBy('id');
    }

    /**
     * Bookings made for the plan: its items' services and its chosen entity.
     *
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * A medical or educational plan starts with its hospital or institute; other items come after it.
     */
    public function needsAnchor(): bool
    {
        return $this->allowsAnchor() && $this->anchor_service_id === null;
    }

    /**
     * Whether any service of the plan is booked, including its chosen entity booked on its own from the service page.
     */
    public function hasBookedService(): bool
    {
        return Booking::query()
            ->where('user_id', $this->user_id)
            ->whereIn('status', Booking::ACTIVE)
            ->where(fn (Builder $query) => $query
                ->where('plan_id', $this->id)
                ->when($this->anchor_service_id, fn (Builder $query, int $anchorServiceId) => $query->orWhere(fn (Builder $alone) => $alone
                    ->whereNull(['plan_id', 'plan_item_id', 'group_trip_id'])
                    ->where('service_id', $anchorServiceId)
                    ->where('end_date', '>=', $this->start_date->toDateString()))))
            ->exists();
    }

    public function allowsAnchor(): bool
    {
        return in_array($this->trip_type, ['medical', 'educational'], true);
    }

    /**
     * The first commitment on a plan day overlapping a time window ("H:i").
     */
    public function overlappingCommitment(int $dayNo, string $start, string $end, ?PlanCommitment $except = null): ?PlanCommitment
    {
        $date = $this->dateOfDay($dayNo)->toDateString();

        return $this->commitments()
            ->whereDate('start_at', $date)
            ->when($except, fn ($query, PlanCommitment $commitment) => $query->whereKeyNot($commitment->id))
            ->get()
            ->first(fn (PlanCommitment $commitment): bool => $start < $commitment->endTime() && $commitment->startTime() < $end);
    }

    /**
     * Items in the order they happen: by day, then by start time.
     *
     * @return HasMany<PlanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PlanItem::class)->orderBy('day_no')->orderBy('start_time')->orderBy('id');
    }

    /**
     * Numbers each day's items 0, 1, 2… in time order.
     */
    public function resequenceItems(): void
    {
        $this->items()->get()->groupBy('day_no')->each(function ($dayItems): void {
            $dayItems->values()->each(function (PlanItem $item, int $position): void {
                if ($item->sort_order !== $position) {
                    $item->update(['sort_order' => $position]);
                }
            });
        });
    }

    /**
     * The calendar date of a plan day (day 1 is the start date).
     */
    public function dateOfDay(int $dayNo): CarbonImmutable
    {
        return $this->start_date->addDays($dayNo - 1);
    }
}
