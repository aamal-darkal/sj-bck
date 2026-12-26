<?php

namespace App\Models;

use Database\Factories\GroupTripFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['provider_id', 'title', 'program', 'start_date', 'end_date', 'price', 'capacity', 'status', 'cancelled_at', 'cancellation_reason'])]
class GroupTrip extends Model
{
    /** @use HasFactory<GroupTripFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'price' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ProviderProfile, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class, 'provider_id');
    }

    /**
     * @return HasMany<GroupTripRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(GroupTripRegistration::class, 'trip_id');
    }

    /**
     * The trip's photos in display order; the first one represents the trip.
     *
     * @return HasMany<GroupTripImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(GroupTripImage::class, 'trip_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Trips of approved offices whose account is active.
     *
     * @param  Builder<GroupTrip>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->whereHas('provider', fn (Builder $provider) => $provider
            ->where('account_status', 'approved')
            ->whereHas('user', fn (Builder $user) => $user->where('status', 'active')));
    }

    /**
     * Trips with the given shown status (open, full or closed), matching currentStatus() for trips that are not cancelled.
     *
     * @param  Builder<GroupTrip>  $query
     */
    public function scopeWhereCurrentStatus(Builder $query, string $status): void
    {
        $registered = '(select coalesce(sum(persons), 0) from group_trip_registrations'
            .' where group_trip_registrations.trip_id = group_trips.id and group_trip_registrations.status = \'registered\')';

        $query->whereNull('cancelled_at')->where(function (Builder $query) use ($status, $registered): void {
            if ($status === 'closed') {
                $query->where('status', 'closed')->orWhereDate('start_date', '<=', today());

                return;
            }

            $query->where('status', '!=', 'closed')
                ->whereDate('start_date', '>', today())
                ->whereRaw($registered.($status === 'full' ? ' >= capacity' : ' < capacity'));
        });
    }

    /**
     * Load the number of registered persons as registered_persons.
     *
     * @param  Builder<GroupTrip>  $query
     */
    public function scopeWithSeats(Builder $query): void
    {
        $query->withSum(['registrations as registered_persons' => fn (Builder $registrations) => $registrations->where('status', 'registered')], 'persons');
    }

    public function registeredPersons(): int
    {
        return (int) ($this->getAttribute('registered_persons')
            ?? $this->registrations()->where('status', 'registered')->sum('persons'));
    }

    public function seatsLeft(): int
    {
        return max(0, $this->capacity - $this->registeredPersons());
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function hasStarted(): bool
    {
        return $this->start_date->lte(today());
    }

    /**
     * The status shown to users: cancelled, closed (by the office or because the trip started), full or open.
     */
    public function currentStatus(): string
    {
        return match (true) {
            $this->isCancelled() => 'cancelled',
            $this->status === 'closed', $this->hasStarted() => 'closed',
            $this->seatsLeft() === 0 => 'full',
            default => 'open',
        };
    }

    public function hasActiveBookings(): bool
    {
        return $this->bookings()->whereIn('status', Booking::ACTIVE)->exists();
    }
}
