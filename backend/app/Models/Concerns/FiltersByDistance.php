<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * For models with "latitude" and "longitude" columns: keeps rows within a radius of a point and adds
 * "distance_sq" (km², flat-map approximation, accurate enough inside Syria and computable without SQL
 * trigonometry) for sorting.
 */
trait FiltersByDistance
{
    /**
     * @param  Builder<static>  $query
     */
    public function scopeNear(Builder $query, float $latitude, float $longitude, float $radiusKm): void
    {
        $table = $this->getTable();
        $kmPerDegree = 111.32;
        $kmPerLongitudeDegree = $kmPerDegree * cos(deg2rad($latitude));
        $distanceSq = "(({$table}.latitude - ?) * ?) * (({$table}.latitude - ?) * ?) + (({$table}.longitude - ?) * ?) * (({$table}.longitude - ?) * ?)";
        $bindings = [$latitude, $kmPerDegree, $latitude, $kmPerDegree, $longitude, $kmPerLongitudeDegree, $longitude, $kmPerLongitudeDegree];

        $query->select("{$table}.*")
            ->selectRaw("{$distanceSq} as distance_sq", $bindings)
            ->whereNotNull("{$table}.latitude")
            ->whereBetween("{$table}.latitude", [$latitude - $radiusKm / $kmPerDegree, $latitude + $radiusKm / $kmPerDegree])
            ->whereRaw("{$distanceSq} <= ?", [...$bindings, $radiusKm * $radiusKm])
            ->orderBy('distance_sq');
    }
}
