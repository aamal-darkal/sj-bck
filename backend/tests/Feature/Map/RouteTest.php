<?php

namespace Tests\Feature\Map;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RouteTest extends TestCase
{
    use RefreshDatabase;

    private const FROM = '33.5113889,36.3066667';

    private const TO = '33.5458300,36.2863900';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.osrm.url' => 'https://osrm.test']);
        Cache::flush();
    }

    private function tourist(): User
    {
        return User::factory()->tourist()->create();
    }

    private function request(array $query = [], ?User $user = null)
    {
        return $this->actingAs($user ?? $this->tourist())->getJson(route('route.show', ['from' => self::FROM, 'to' => self::TO, ...$query]));
    }

    public function test_the_road_route_is_returned_as_a_line(): void
    {
        Http::fake(['osrm.test/*' => Http::response([
            'code' => 'Ok',
            'routes' => [[
                'distance' => 5400.0,
                'duration' => 660.0,
                'geometry' => ['type' => 'LineString', 'coordinates' => [[36.3066667, 33.5113889], [36.2950, 33.5300], [36.2863900, 33.5458300]]],
            ]],
        ])]);

        $this->request()
            ->assertOk()
            ->assertJsonPath('data.geometry.type', 'LineString')
            ->assertJsonCount(3, 'data.geometry.coordinates')
            ->assertJsonPath('data.distance_km', 5.4)
            ->assertJsonPath('data.duration_minutes', 11)
            ->assertJsonPath('data.approximate', false);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/route/v1/driving/36.3066667,33.5113889;36.28639,33.54583')
            && $request['overview'] === 'full' && $request['geometries'] === 'geojson');
    }

    public function test_a_straight_line_marked_approximate_is_returned_when_osrm_is_unavailable(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));

        $this->request()
            ->assertOk()
            ->assertJsonPath('data.approximate', true)
            ->assertJsonPath('data.geometry.coordinates', [[36.3066667, 33.5113889], [36.28639, 33.54583]]);

        $this->assertGreaterThan(0, $this->request()->json('data.distance_km'));
        $this->assertTrue(Cache::has('osrm:unavailable'));
    }

    public function test_a_server_error_or_a_missing_route_also_falls_back(): void
    {
        Http::fake(['osrm.test/*' => Http::response('Service Unavailable', 503)]);
        $this->request()->assertOk()->assertJsonPath('data.approximate', true);

        Cache::flush();
        Http::fake(['osrm.test/*' => Http::response(['code' => 'NoRoute'])]);
        $this->request()->assertOk()->assertJsonPath('data.approximate', true);
    }

    public function test_points_must_be_well_formed_and_inside_syria(): void
    {
        Http::fake();

        $this->request(['from' => 'abc'])->assertUnprocessable()->assertJsonValidationErrors('from');
        $this->request(['to' => '33.5'])->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->request(['from' => '48.8566,2.3522'])->assertUnprocessable()->assertJsonValidationErrors('from');
        $this->request(['to' => '30.0444,31.2357'])->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->actingAs($this->tourist())->getJson(route('route.show'))->assertUnprocessable()->assertJsonValidationErrors(['from', 'to']);

        Http::assertNothingSent();
    }

    public function test_only_verified_tourists_can_ask_for_a_route(): void
    {
        Http::fake();

        $this->getJson(route('route.show', ['from' => self::FROM, 'to' => self::TO]))->assertUnauthorized();
        $this->request(user: User::factory()->admin()->create())->assertForbidden();
        $this->request(user: User::factory()->provider()->create())->assertForbidden();
        $this->request(user: User::factory()->tourist()->unverified()->create())->assertForbidden()->assertJsonPath('reason', 'email_unverified');

        Http::assertNothingSent();
    }

    public function test_requests_are_throttled_per_user(): void
    {
        Http::fake(['osrm.test/*' => Http::response(['code' => 'NoRoute'])]);
        $user = $this->tourist();

        foreach (range(1, 30) as $ignored) {
            $this->request(user: $user)->assertOk();
        }

        $this->request(user: $user)->assertTooManyRequests();
        $this->request(user: $this->tourist())->assertOk();
    }
}
