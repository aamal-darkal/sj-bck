<?php

namespace App\Services\Distance;

/**
 * The road distance between two consecutive stops. "haversine" means OSRM was unavailable and the distance is an estimate.
 */
final readonly class Leg
{
    /**
     * @param  'osrm'|'haversine'  $source
     */
    public function __construct(
        public float $distanceKm,
        public float $durationMinutes,
        public string $source,
    ) {}

    public function isApproximate(): bool
    {
        return $this->source === 'haversine';
    }
}
