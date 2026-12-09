<?php

namespace App\Services\Geocoding;

use App\Rules\WithinSyria;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Place-name search through Nominatim, restricted to Syria.
 * Follows the public server's policy: an identifying User-Agent, at most one request per second across all users,
 * and cached answers. Only the search text is sent; nothing about the user.
 */
class Geocoder
{
    private const LIMIT = 5;

    private const CACHE_HOURS = 24;

    private const GLOBAL_KEY = 'nominatim:global';

    /**
     * @return array{results: array<int, array{display_name: string, latitude: float, longitude: float}>, status: 'ok'|'busy'|'unavailable'}
     */
    public function search(string $query): array
    {
        $key = 'geocode:'.md5(Str::lower(Str::squish($query)));

        if (is_array($cached = Cache::get($key))) {
            return ['results' => $cached, 'status' => 'ok'];
        }

        if (! RateLimiter::attempt(self::GLOBAL_KEY, 1, fn (): bool => true, 1)) {
            return ['results' => [], 'status' => 'busy'];
        }

        $results = $this->fetch($query);

        if ($results === null) {
            return ['results' => [], 'status' => 'unavailable'];
        }

        Cache::put($key, $results, now()->addHours(self::CACHE_HOURS));

        return ['results' => $results, 'status' => 'ok'];
    }

    /**
     * @return array<int, array{display_name: string, latitude: float, longitude: float}>|null null when the server cannot be used
     */
    private function fetch(string $query): ?array
    {
        [$south, $north] = WithinSyria::BOUNDS['latitude'];
        [$west, $east] = WithinSyria::BOUNDS['longitude'];

        try {
            $response = Http::timeout((int) config('services.nominatim.timeout'))
                ->withUserAgent((string) config('services.nominatim.user_agent'))
                ->acceptJson()
                ->get(rtrim((string) config('services.nominatim.url'), '/').'/search', [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'countrycodes' => 'sy',
                    'viewbox' => "{$west},{$north},{$east},{$south}",
                    'bounded' => 1,
                    'accept-language' => 'ar',
                    'limit' => self::LIMIT,
                ]);
        } catch (ConnectionException) {
            return null;
        }

        if ($response->failed() || ! is_array($response->json())) {
            return null;
        }

        return collect($response->json())
            ->filter(fn (mixed $item): bool => is_array($item) && is_numeric($item['lat'] ?? null) && is_numeric($item['lon'] ?? null) && is_string($item['display_name'] ?? null))
            ->map(fn (array $item): array => [
                'display_name' => $item['display_name'],
                'latitude' => round((float) $item['lat'], 5),
                'longitude' => round((float) $item['lon'], 5),
            ])
            ->filter(fn (array $item): bool => $item['latitude'] >= $south && $item['latitude'] <= $north && $item['longitude'] >= $west && $item['longitude'] <= $east)
            ->take(self::LIMIT)
            ->values()
            ->all();
    }
}
