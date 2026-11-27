<?php

namespace App\Models;

use Database\Factories\PublicPlaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'governorate_id', 'name', 'description', 'latitude', 'longitude', 'is_always_open',
    'estimated_duration_minutes', 'entry_price', 'is_outdoor', 'main_image', 'avg_rating', 'is_active',
])]
class PublicPlace extends Model
{
    /** @use HasFactory<PublicPlaceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_always_open' => 'boolean',
            'entry_price' => 'decimal:2',
            'is_outdoor' => 'boolean',
            'avg_rating' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Keeps places within $radiusKm of a point and adds "distance_sq" (km², flat-map approximation,
     * accurate enough inside Syria and computable without SQL trigonometry) for sorting.
     *
     * @param  Builder<PublicPlace>  $query
     */
    public function scopeNear(Builder $query, float $latitude, float $longitude, float $radiusKm): void
    {
        $kmPerDegree = 111.32;
        $kmPerLongitudeDegree = $kmPerDegree * cos(deg2rad($latitude));
        $distanceSq = '((latitude - ?) * ?) * ((latitude - ?) * ?) + ((longitude - ?) * ?) * ((longitude - ?) * ?)';
        $bindings = [$latitude, $kmPerDegree, $latitude, $kmPerDegree, $longitude, $kmPerLongitudeDegree, $longitude, $kmPerLongitudeDegree];

        $query->select('public_places.*')
            ->selectRaw("{$distanceSq} as distance_sq", $bindings)
            ->whereBetween('latitude', [$latitude - $radiusKm / $kmPerDegree, $latitude + $radiusKm / $kmPerDegree])
            ->whereRaw("{$distanceSq} <= ?", [...$bindings, $radiusKm * $radiusKm])
            ->orderBy('distance_sq');
    }

    /**
     * Whether ratings or tourists' plans refer to this place, so it must be deactivated, not deleted.
     */
    public function isInUse(): bool
    {
        return $this->ratings()->exists() || DB::table('plan_items')->where('place_id', $this->id)->exists();
    }

    /**
     * @return BelongsTo<Governorate, $this>
     */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /**
     * @return HasMany<PlaceWorkingHour, $this>
     */
    public function workingHours(): HasMany
    {
        return $this->hasMany(PlaceWorkingHour::class, 'place_id');
    }

    /**
     * @return HasMany<PlaceImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(PlaceImage::class, 'place_id')->orderBy('sort_order');
    }

    /**
     * @return BelongsToMany<Interest, $this>
     */
    public function interests(): BelongsToMany
    {
        return $this->belongsToMany(Interest::class, 'place_interests', 'place_id', 'interest_id');
    }

    /**
     * @return HasMany<Rating, $this>
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class, 'place_id');
    }
}
