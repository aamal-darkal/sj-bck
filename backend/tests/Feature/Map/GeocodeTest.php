<?php

namespace Tests\Feature\Map;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class GeocodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.nominatim.url' => 'https://nominatim.test', 'services.nominatim.user_agent' => 'SmartJourneyTest/1.0']);
        Cache::flush();
        RateLimiter::clear('nominatim:global');
    }

    private function search(string $query = 'قلعة دمشق', ?User $user = null)
    {
        return $this->actingAs($user ?? User::factory()->admin()->create())->getJson(route('geocode', ['q' => $query]));
    }

    public function test_the_search_is_restricted_to_syria_and_identifies_the_app(): void
    {
        Http::fake(['nominatim.test/*' => Http::response([
            ['display_name' => 'قلعة دمشق، دمشق، سوريا', 'lat' => '33.5116670', 'lon' => '36.3019440'],
            ['display_name' => 'خارج سوريا', 'lat' => '30.0444', 'lon' => '31.2357'],
            ['display_name' => 'ناقص'],
        ])]);

        $this->search()
            ->assertOk()
            ->assertExactJson(['data' => [['display_name' => 'قلعة دمشق، دمشق، سوريا', 'latitude' => 33.51167, 'longitude' => 36.30194]], 'meta' => ['status' => 'ok']]);

        Http::assertSent(fn ($request): bool => $request->hasHeader('User-Agent', 'SmartJourneyTest/1.0')
            && $request['countrycodes'] === 'sy' && $request['bounded'] === 1 && $request['q'] === 'قلعة دمشق' && $request['limit'] === 5);
    }

    public function test_providers_may_search_and_tourists_and_guests_may_not(): void
    {
        Http::fake(['nominatim.test/*' => Http::response([])]);

        $this->search(user: User::factory()->provider()->create())->assertOk()->assertJsonPath('data', []);
        $this->search(user: User::factory()->tourist()->create())->assertForbidden();
        $this->search(user: User::factory()->admin()->unverified()->create())->assertForbidden()->assertJsonPath('reason', 'email_unverified');

        Http::assertSentCount(1);
    }

    public function test_guests_are_unauthorized(): void
    {
        Http::fake();

        $this->getJson(route('geocode', ['q' => 'دمشق']))->assertUnauthorized();

        Http::assertNothingSent();
    }

    public function test_the_search_text_is_required_and_short(): void
    {
        Http::fake();

        foreach ([[], ['q' => 'د'], ['q' => str_repeat('م', 101)]] as $query) {
            $this->actingAs(User::factory()->admin()->create())->getJson(route('geocode', $query))->assertUnprocessable()->assertJsonValidationErrors('q');
        }

        Http::assertNothingSent();
    }

    public function test_the_same_search_is_answered_from_the_cache(): void
    {
        Http::fake(['nominatim.test/*' => Http::response([['display_name' => 'حلب', 'lat' => '36.2021', 'lon' => '37.1343']])]);
        $admin = User::factory()->admin()->create();

        $this->search('حلب', $admin)->assertOk();
        RateLimiter::clear('nominatim:global');
        $this->travel(2)->seconds();
        $this->search('  حلب ', $admin)->assertOk()->assertJsonPath('data.0.display_name', 'حلب');

        Http::assertSentCount(1);
    }

    public function test_an_unreachable_geocoder_answers_softly_and_is_not_cached(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));
        $this->search()->assertOk()->assertJsonPath('data', [])->assertJsonPath('meta.status', 'unavailable');

        Http::fake(['nominatim.test/*' => Http::response('Error', 500)]);
        RateLimiter::clear('nominatim:global');
        $this->search()->assertOk()->assertJsonPath('meta.status', 'unavailable');
        $this->assertNull(Cache::get('geocode:'.md5('قلعة دمشق')));
    }

    public function test_the_public_server_is_called_at_most_once_per_second_across_users(): void
    {
        Http::fake(['nominatim.test/*' => Http::response([])]);

        $this->search('دمشق')->assertOk()->assertJsonPath('meta.status', 'ok');
        $this->search('حلب')->assertOk()->assertJsonPath('data', [])->assertJsonPath('meta.status', 'busy');

        Http::assertSentCount(1);
    }

    public function test_one_user_is_throttled_to_one_search_per_second(): void
    {
        Http::fake(['nominatim.test/*' => Http::response([])]);
        $admin = User::factory()->admin()->create();

        $this->search('دمشق', $admin)->assertOk();
        $this->search('حلب', $admin)->assertTooManyRequests();
    }
}
