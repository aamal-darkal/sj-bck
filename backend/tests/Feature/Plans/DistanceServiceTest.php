<?php

namespace Tests\Feature\Plans;

use App\Models\DistanceCache;
use App\Models\PublicPlace;
use App\Services\Distance\DistanceService;
use App\Services\Distance\Stop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DistanceServiceTest extends TestCase
{
    use RefreshDatabase;

    private PublicPlace $umayyad;

    private PublicPlace $citadel;

    private PublicPlace $qasioun;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.osrm.url' => 'https://osrm.test']);
        $this->umayyad = PublicPlace::factory()->create(['latitude' => 33.5113889, 'longitude' => 36.3066667]);
        $this->citadel = PublicPlace::factory()->create(['latitude' => 33.5116670, 'longitude' => 36.3019440]);
        $this->qasioun = PublicPlace::factory()->create(['latitude' => 33.5458300, 'longitude' => 36.2863900]);
    }

    /**
     * @param  array<int, array{0: float, 1: float}>  $legs  [meters, seconds]
     */
    private function osrmReturns(array $legs): void
    {
        Http::fake(['osrm.test/*' => Http::response([
            'code' => 'Ok',
            'routes' => [['legs' => array_map(fn (array $leg): array => ['distance' => $leg[0], 'duration' => $leg[1]], $legs)]],
        ])]);
    }

    private function service(): DistanceService
    {
        return app(DistanceService::class);
    }

    public function test_osrm_returns_every_leg_in_one_request_and_they_are_cached(): void
    {
        $this->osrmReturns([[900, 180], [6200, 720]]);

        $legs = $this->service()->legs([Stop::place($this->umayyad), Stop::place($this->citadel), Stop::place($this->qasioun)]);

        $this->assertSame([0.9, 6.2], [$legs[0]->distanceKm, $legs[1]->distanceKm]);
        $this->assertSame(12.0, $legs[1]->durationMinutes);
        $this->assertFalse($legs[0]->isApproximate());
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/route/v1/driving/36.3066667,33.5113889;36.301944,33.511667;'));
        $this->assertSame(2, DistanceCache::query()->where('source', 'osrm')->count());
    }

    public function test_cached_pairs_are_used_in_either_direction_without_calling_osrm(): void
    {
        $this->osrmReturns([[900, 180]]);
        $this->service()->between(Stop::place($this->umayyad), Stop::place($this->citadel));

        $leg = $this->service()->between(Stop::place($this->citadel), Stop::place($this->umayyad));

        $this->assertSame(0.9, $leg->distanceKm);
        Http::assertSentCount(1);
        $this->assertSame(1, DistanceCache::count());
    }

    public function test_when_osrm_is_down_the_road_distance_is_estimated_and_osrm_is_skipped_for_a_while(): void
    {
        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;

            throw new ConnectionException('timed out');
        });

        $leg = $this->service()->between(Stop::place($this->umayyad), Stop::place($this->qasioun));

        $straightKm = 4.2;
        $this->assertTrue($leg->isApproximate());
        $this->assertEqualsWithDelta($straightKm * DistanceService::ROAD_FACTOR, $leg->distanceKm, 0.3);
        $this->assertEqualsWithDelta($leg->distanceKm / DistanceService::AVERAGE_SPEED_KMH * 60, $leg->durationMinutes, 0.01);
        $this->assertSame('haversine', DistanceCache::sole()->source);
        $this->assertSame(1, $attempts, 'a silent server is waited for only once');

        $this->assertTrue($this->service()->between(Stop::place($this->citadel), Stop::place($this->qasioun))->isApproximate());
        $this->assertSame(1, $attempts, 'OSRM is skipped while it is marked unavailable');
    }

    public function test_server_errors_also_fall_back(): void
    {
        Http::fake(['osrm.test/*' => Http::response('Service Unavailable', 503)]);

        $this->assertTrue($this->service()->between(Stop::place($this->umayyad), Stop::place($this->qasioun))->isApproximate());
        $this->assertTrue(Cache::has('osrm:unavailable'));
    }

    public function test_no_route_falls_back_without_pausing_osrm(): void
    {
        Http::fake(['osrm.test/*' => Http::response(['code' => 'NoRoute', 'routes' => []])]);

        $this->assertTrue($this->service()->between(Stop::place($this->umayyad), Stop::place($this->qasioun))->isApproximate());
        $this->assertFalse(Cache::has('osrm:unavailable'));
    }

    public function test_estimates_are_retried_with_osrm_after_a_minute(): void
    {
        $this->freezeTime();
        $osrmIsUp = false;
        Http::fake(function () use (&$osrmIsUp) {
            if (! $osrmIsUp) {
                throw new ConnectionException('timed out');
            }

            return Http::response(['code' => 'Ok', 'routes' => [['legs' => [['distance' => 6800, 'duration' => 840]]]]]);
        });
        $this->service()->between(Stop::place($this->umayyad), Stop::place($this->qasioun));

        $osrmIsUp = true;
        $this->assertTrue($this->service()->between(Stop::place($this->umayyad), Stop::place($this->qasioun))->isApproximate(), 'still fresh');

        $this->travel(61)->seconds();
        $leg = $this->service()->between(Stop::place($this->umayyad), Stop::place($this->qasioun));

        $this->assertSame(6.8, $leg->distanceKm);
        $this->assertSame('osrm', DistanceCache::sole()->source);
    }

    public function test_free_points_are_cached_in_the_app_cache(): void
    {
        $this->osrmReturns([[2500, 300]]);
        $start = Stop::point(33.51381, 36.27652);

        $this->service()->between($start, Stop::place($this->umayyad));
        $again = $this->service()->between(Stop::point(33.51383, 36.27654), Stop::place($this->umayyad));

        $this->assertSame(2.5, $again->distanceKm);
        Http::assertSentCount(1);
        $this->assertSame(0, DistanceCache::count());
    }

    public function test_the_same_location_needs_no_request(): void
    {
        Http::fake();

        $leg = $this->service()->between(Stop::place($this->umayyad), Stop::place($this->umayyad));

        $this->assertSame(0.0, $leg->distanceKm);
        Http::assertNothingSent();
    }
}
