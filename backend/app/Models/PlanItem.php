<?php

namespace App\Models;

use Database\Factories\PlanItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A plan entry: a place or service visit, a stay (accommodation from day_no to end_day_no), or free time.
 */
#[Fillable([
    'plan_id', 'day_no', 'end_day_no', 'sort_order', 'item_type', 'place_id', 'service_id', 'start_time', 'end_time',
    'distance_km_from_prev', 'transport_cost', 'item_cost',
])]
class PlanItem extends Model
{
    /** @use HasFactory<PlanItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'distance_km_from_prev' => 'decimal:2',
            'transport_cost' => 'decimal:2',
            'item_cost' => 'decimal:2',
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
     * @return BelongsTo<PublicPlace, $this>
     */
    public function place(): BelongsTo
    {
        return $this->belongsTo(PublicPlace::class, 'place_id');
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * The booking that currently holds this item's service, if any.
     *
     * @return HasOne<Booking, $this>
     */
    public function activeBooking(): HasOne
    {
        return $this->hasOne(Booking::class)->ofMany(['id' => 'max'], fn ($query) => $query->whereIn('status', Booking::ACTIVE));
    }

    public function isStay(): bool
    {
        return $this->item_type === 'stay';
    }

    public function lastDay(): int
    {
        return $this->end_day_no ?? $this->day_no;
    }
}
