<?php

namespace App\Services\Distance;

/**
 * A drawn route: a GeoJSON LineString geometry ([longitude, latitude] pairs) with its distance and duration.
 */
final readonly class RoutePath
{
    /**
     * @param  array<int, array{0: float, 1: float}>  $coordinates
     */
    public function __construct(
        public array $coordinates,
        public float $distanceKm,
        public float $durationMinutes,
        public bool $approximate,
    ) {}
}
