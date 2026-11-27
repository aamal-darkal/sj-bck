<?php

namespace App\Services\Distance;

use App\Models\PublicPlace;
use App\Models\Service;

/**
 * A point on a route: a place or a service (cached by id in distance_cache), or a free point such as a trip's start.
 */
final readonly class Stop
{
    /**
     * @param  'place'|'service'|null  $type
     */
    public function __construct(
        public float $latitude,
        public float $longitude,
        public ?string $type = null,
        public ?int $id = null,
    ) {}

    public static function place(PublicPlace $place): self
    {
        return new self((float) $place->latitude, (float) $place->longitude, 'place', $place->id);
    }

    public static function service(Service $service): self
    {
        return new self((float) $service->latitude, (float) $service->longitude, 'service', $service->id);
    }

    public static function point(float $latitude, float $longitude): self
    {
        return new self($latitude, $longitude);
    }

    public function isKnown(): bool
    {
        return $this->type !== null && $this->id !== null;
    }

    public function sameLocationAs(self $other): bool
    {
        return abs($this->latitude - $other->latitude) < 0.00001 && abs($this->longitude - $other->longitude) < 0.00001;
    }
}
