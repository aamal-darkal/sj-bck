<?php

namespace App\Services\Distance;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * The road route between two points for drawing on the map, from OSRM.
 * When OSRM is unavailable or finds no route, a straight line with an estimated distance is returned, marked approximate.
 * Positions are used only for the request and are neither stored nor logged.
 */
class RouteService
{
    public function __construct(private DistanceService $distances) {}

    public function between(Stop $from, Stop $to): RoutePath
    {
        return $this->osrm($from, $to) ?? $this->straightLine($from, $to);
    }

    private function osrm(Stop $from, Stop $to): ?RoutePath
    {
        if (Cache::has(DistanceService::UNAVAILABLE_KEY)) {
            return null;
        }

        $url = rtrim((string) config('services.osrm.url'), '/')
            ."/route/v1/driving/{$from->longitude},{$from->latitude};{$to->longitude},{$to->latitude}";

        try {
            $response = Http::timeout((int) config('services.osrm.timeout'))
                ->retry(2, 200, throw: false)
                ->get($url, ['overview' => 'full', 'geometries' => 'geojson', 'steps' => 'false']);
        } catch (ConnectionException) {
            Cache::put(DistanceService::UNAVAILABLE_KEY, true, DistanceService::UNAVAILABLE_SECONDS);

            return null;
        }

        if ($response->serverError() || $response->status() === 429) {
            Cache::put(DistanceService::UNAVAILABLE_KEY, true, DistanceService::UNAVAILABLE_SECONDS);

            return null;
        }

        $route = $response->json('routes.0');

        if ($response->json('code') !== 'Ok' || ! is_array($route) || ! is_array($route['geometry']['coordinates'] ?? null) || count($route['geometry']['coordinates']) < 2) {
            return null;
        }

        return new RoutePath($route['geometry']['coordinates'], $route['distance'] / 1000, $route['duration'] / 60, false);
    }

    private function straightLine(Stop $from, Stop $to): RoutePath
    {
        $leg = $this->distances->estimate($from, $to);

        return new RoutePath([[$from->longitude, $from->latitude], [$to->longitude, $to->latitude]], $leg->distanceKm, $leg->durationMinutes, true);
    }
}
