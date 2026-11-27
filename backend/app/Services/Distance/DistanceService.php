<?php

namespace App\Services\Distance;

use App\Models\DistanceCache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Road distances between consecutive stops.
 *
 * 1. Cache: places/services in distance_cache (either direction); free points in the app cache by rounded coordinates.
 * 2. OSRM: one route request for all stops; each leg is cached.
 * 3. Fallback when OSRM is unavailable or finds no route: straight-line distance × road factor at an average speed.
 *    Fallback results become stale after a day so OSRM is tried again; after an outage OSRM is skipped for a while.
 */
class DistanceService
{
    public const ROAD_FACTOR = 1.3;

    public const AVERAGE_SPEED_KMH = 50;

    /** Hours after which an approximate (fallback) distance is asked from OSRM again. */
    public const APPROXIMATE_RETRY_HOURS = 24;

    private const UNAVAILABLE_KEY = 'osrm:unavailable';

    private const UNAVAILABLE_SECONDS = 300;

    private const POINT_TTL_DAYS = 30;

    /**
     * @param  array<int, Stop>  $stops
     * @return array<int, Leg> one leg per consecutive pair
     */
    public function legs(array $stops): array
    {
        $stops = array_values($stops);
        $legs = [];
        $missing = [];

        for ($i = 0; $i < count($stops) - 1; $i++) {
            [$from, $to] = [$stops[$i], $stops[$i + 1]];

            if ($from->sameLocationAs($to)) {
                $legs[$i] = new Leg(0, 0, 'osrm');
            } elseif ($cached = $this->cached($from, $to)) {
                $legs[$i] = $cached;
            } else {
                $missing[] = $i;
            }
        }

        if ($missing !== []) {
            $routed = $this->osrmLegs($stops);

            foreach ($missing as $i) {
                $legs[$i] = $routed[$i] ?? $this->estimate($stops[$i], $stops[$i + 1]);
                $this->remember($stops[$i], $stops[$i + 1], $legs[$i]);
            }
        }

        ksort($legs);

        return $legs;
    }

    public function between(Stop $from, Stop $to): Leg
    {
        return $this->legs([$from, $to])[0];
    }

    private function cached(Stop $from, Stop $to): ?Leg
    {
        if ($from->isKnown() && $to->isKnown()) {
            $row = DistanceCache::query()->where($this->pairKey($from, $to))->first();

            if (! $row || ($row->source === 'haversine' && $row->updated_at->lt(now()->subHours(self::APPROXIMATE_RETRY_HOURS)))) {
                return null;
            }

            return new Leg($row->distance_km, (float) $row->duration_minutes, $row->source);
        }

        $value = Cache::get($this->pointKey($from, $to));

        return $value ? new Leg($value['km'], $value['minutes'], $value['source']) : null;
    }

    private function remember(Stop $from, Stop $to, Leg $leg): void
    {
        if ($from->isKnown() && $to->isKnown()) {
            DistanceCache::query()->updateOrCreate($this->pairKey($from, $to), [
                'distance_km' => round($leg->distanceKm, 2),
                'duration_minutes' => round($leg->durationMinutes, 2),
                'source' => $leg->source,
            ]);

            return;
        }

        $ttl = $leg->isApproximate() ? now()->addHours(self::APPROXIMATE_RETRY_HOURS) : now()->addDays(self::POINT_TTL_DAYS);
        Cache::put($this->pointKey($from, $to), ['km' => $leg->distanceKm, 'minutes' => $leg->durationMinutes, 'source' => $leg->source], $ttl);
    }

    /**
     * @param  array<int, Stop>  $stops
     * @return array<int, Leg>|null null when OSRM cannot be used; a missing index means OSRM found no route for that leg
     */
    private function osrmLegs(array $stops): ?array
    {
        if (Cache::has(self::UNAVAILABLE_KEY)) {
            return null;
        }

        $coordinates = implode(';', array_map(fn (Stop $stop): string => "{$stop->longitude},{$stop->latitude}", $stops));
        $url = rtrim((string) config('services.osrm.url'), '/')."/route/v1/driving/{$coordinates}";

        try {
            $response = Http::timeout((int) config('services.osrm.timeout'))
                ->retry(2, 200, throw: false)
                ->get($url, ['overview' => 'false', 'steps' => 'false']);
        } catch (ConnectionException) {
            Cache::put(self::UNAVAILABLE_KEY, true, self::UNAVAILABLE_SECONDS);

            return null;
        }

        if ($response->serverError() || $response->status() === 429) {
            Cache::put(self::UNAVAILABLE_KEY, true, self::UNAVAILABLE_SECONDS);

            return null;
        }

        $legs = $response->json('routes.0.legs');

        if ($response->json('code') !== 'Ok' || ! is_array($legs) || count($legs) !== count($stops) - 1) {
            return [];
        }

        return array_map(fn (array $leg): Leg => new Leg($leg['distance'] / 1000, $leg['duration'] / 60, 'osrm'), $legs);
    }

    private function estimate(Stop $from, Stop $to): Leg
    {
        $earthRadiusKm = 6371;
        $deltaLat = deg2rad($to->latitude - $from->latitude);
        $deltaLng = deg2rad($to->longitude - $from->longitude);
        $a = sin($deltaLat / 2) ** 2 + cos(deg2rad($from->latitude)) * cos(deg2rad($to->latitude)) * sin($deltaLng / 2) ** 2;
        $roadKm = 2 * $earthRadiusKm * asin(min(1, sqrt($a))) * self::ROAD_FACTOR;

        return new Leg($roadKm, $roadKm / self::AVERAGE_SPEED_KMH * 60, 'haversine');
    }

    /**
     * @return array{from_type: string, from_id: int, to_type: string, to_id: int}
     */
    private function pairKey(Stop $from, Stop $to): array
    {
        [$first, $second] = strcmp("{$from->type}:{$from->id}", "{$to->type}:{$to->id}") <= 0 ? [$from, $to] : [$to, $from];

        return ['from_type' => $first->type, 'from_id' => $first->id, 'to_type' => $second->type, 'to_id' => $second->id];
    }

    private function pointKey(Stop $from, Stop $to): string
    {
        $points = [sprintf('%.4f,%.4f', $from->latitude, $from->longitude), sprintf('%.4f,%.4f', $to->latitude, $to->longitude)];
        sort($points);

        return 'distance:'.implode(';', $points);
    }
}
