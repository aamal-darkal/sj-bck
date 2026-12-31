<?php

namespace App\Models;

use App\Enums\ActivityLevel;
use App\Models\Concerns\FiltersByDistance;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'provider_id', 'template_id', 'name', 'price', 'pricing_unit', 'governorate_id', 'latitude', 'longitude',
    'estimated_duration_minutes', 'activity_level', 'avg_rating', 'is_visible',
])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use FiltersByDistance, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'activity_level' => ActivityLevel::class,
            'avg_rating' => 'decimal:2',
            'ratings_count' => 'integer',
            'is_visible' => 'boolean',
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
     * @return BelongsTo<ServiceTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(ServiceTemplate::class, 'template_id');
    }

    /**
     * @return BelongsTo<Governorate, $this>
     */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /**
     * @return HasMany<ServiceFieldValue, $this>
     */
    public function fieldValues(): HasMany
    {
        return $this->hasMany(ServiceFieldValue::class);
    }

    /**
     * @return BelongsToMany<Interest, $this>
     */
    public function interests(): BelongsToMany
    {
        return $this->belongsToMany(Interest::class, 'service_interests');
    }

    /**
     * @return HasOne<ServiceBookingConfig, $this>
     */
    public function bookingConfig(): HasOne
    {
        return $this->hasOne(ServiceBookingConfig::class);
    }

    /**
     * @return HasMany<ServicePeriod, $this>
     */
    public function periods(): HasMany
    {
        return $this->hasMany(ServicePeriod::class);
    }

    /**
     * The phases of a medical service's treatment, in order from its first day.
     *
     * @return HasMany<TreatmentPhase, $this>
     */
    public function treatmentPhases(): HasMany
    {
        return $this->hasMany(TreatmentPhase::class)->orderBy('sort_order');
    }

    /**
     * @param  array<int, array{days: int, max_activity: string|null}>  $phases  in order
     */
    public function replaceTreatmentPhases(array $phases): void
    {
        $this->treatmentPhases()->delete();
        $this->treatmentPhases()->createMany(array_map(
            fn (array $phase, int $order): array => [...$phase, 'sort_order' => $order],
            array_values($phases),
            array_keys(array_values($phases)),
        ));
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Adds "is_in_use": the service has bookings, ratings or appears in tourists' plans, so it must be hidden, not deleted.
     *
     * @param  Builder<Service>  $query
     */
    public function scopeWithUsage(Builder $query): void
    {
        $usedBy = collect(['bookings', 'ratings', 'complaints', 'plan_items', 'plan_commitments'])
            ->map(fn (string $table): string => "exists (select 1 from {$table} where {$table}.service_id = services.id)")
            ->implode(' or ');

        $query->select('services.*')->selectRaw("({$usedBy}) as is_in_use");
    }

    /**
     * Services tourists may see: visible, from an approved provider whose account is active.
     *
     * @param  Builder<Service>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where('services.is_visible', true)
            ->whereHas('provider', fn (Builder $provider) => $provider
                ->where('account_status', 'approved')
                ->whereHas('user', fn (Builder $user) => $user->where('status', 'active')));
    }

    /**
     * Services whose category is marked as an anchor for the trip type (e.g. hospitals for medical trips).
     */
    public function scopeAnchorFor(Builder $query, string $tripType): void
    {
        $query->whereHas('template.category.tripTypes', fn (Builder $tripTypes) => $tripTypes
            ->where('trip_type', $tripType)
            ->where('is_anchor', true));
    }

    public function isAnchorFor(string $tripType): bool
    {
        return self::query()->publiclyVisible()->anchorFor($tripType)->whereKey($this->id)->exists();
    }

    /**
     * Services linked to a booking system: the service has a booking config and its provider an integration.
     */
    public function scopeBookable(Builder $query): void
    {
        $query->whereHas('bookingConfig')->whereHas('provider.integration');
    }

    /**
     * Uses loaded relations when present (load bookingConfig and provider.integration to avoid queries).
     */
    public function isBookable(): bool
    {
        return $this->bookingConfig !== null && $this->provider?->integration !== null;
    }

    /**
     * The extra fields the provider asks the tourist for when booking (empty when none are defined).
     *
     * @return array<int, array{key: string, label: string, type: string, required: bool, options?: array<int, string>}>
     */
    public function bookingFields(): array
    {
        return $this->bookingConfig?->booking_fields ?? [];
    }

    public function isPubliclyVisible(): bool
    {
        return static::query()->publiclyVisible()->whereKey($this->id)->exists();
    }

    public function isInUse(): bool
    {
        return (bool) static::query()->withUsage()->whereKey($this->id)->value('is_in_use');
    }

    /**
     * @return HasMany<Rating, $this>
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }
}
