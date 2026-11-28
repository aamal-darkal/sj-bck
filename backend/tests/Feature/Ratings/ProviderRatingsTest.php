<?php

namespace Tests\Feature\Ratings;

use App\Models\ProviderProfile;
use App\Models\Rating;
use App\Models\Service;
use App\Models\User;
use App\Services\RatingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderRatingsTest extends TestCase
{
    use RefreshDatabase;

    private ProviderProfile $provider;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = ProviderProfile::factory()->create();
        $this->service = $this->serviceOf($this->provider, 'غرفة مزدوجة');
    }

    public function test_providers_see_ratings_of_their_own_services_only(): void
    {
        $author = User::factory()->tourist()->create(['name' => 'ليلى الأحمد']);
        Rating::factory()->forService($this->service)->for($author)->create(['stars' => 4, 'comment' => 'نظيفة']);
        Rating::factory()->forService(Service::factory()->create())->create();

        $response = $this->actingAs($this->provider->user)->getJson(route('provider.ratings.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.author_first_name', 'ليلى')
            ->assertJsonPath('data.0.comment', 'نظيفة')
            ->assertJsonPath('data.0.service.name', 'غرفة مزدوجة');

        $this->assertStringNotContainsString($author->email, json_encode($response->json(), JSON_UNESCAPED_UNICODE));
        $this->assertStringNotContainsString('الأحمد', json_encode($response->json(), JSON_UNESCAPED_UNICODE));
        $this->assertArrayNotHasKey('user_id', $response->json('data.0'));
    }

    public function test_hidden_comments_are_left_out(): void
    {
        $rating = Rating::factory()->forService($this->service)->create(['comment' => 'تعليق مخفي']);
        $rating->forceFill(['hidden_at' => now()])->save();

        $response = $this->actingAs($this->provider->user)->getJson(route('provider.ratings.index'))
            ->assertJsonPath('data.0.comment', null)
            ->assertJsonPath('data.0.comment_hidden', true);

        $this->assertStringNotContainsString('تعليق مخفي', json_encode($response->json(), JSON_UNESCAPED_UNICODE));
    }

    public function test_ratings_can_be_filtered_by_one_of_the_providers_services(): void
    {
        $other = $this->serviceOf($this->provider, 'جناح');
        Rating::factory()->forService($this->service)->create();
        Rating::factory()->forService($other)->create();

        $this->actingAs($this->provider->user)->getJson(route('provider.ratings.index', ['service_id' => $other->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.service.id', $other->id);
    }

    public function test_filtering_by_another_providers_service_is_not_found(): void
    {
        $foreign = Service::factory()->create();
        Rating::factory()->forService($foreign)->create();

        $this->actingAs($this->provider->user)->getJson(route('provider.ratings.index', ['service_id' => $foreign->id]))->assertNotFound();
        $this->actingAs($this->provider->user)->getJson(route('provider.ratings.index', ['service_id' => 999999]))->assertNotFound();
    }

    public function test_the_summary_gives_average_count_and_distribution_per_service(): void
    {
        $unrated = $this->serviceOf($this->provider, 'جناح');
        $ratings = app(RatingService::class);

        foreach ([5, 5, 2] as $stars) {
            $ratings->save(User::factory()->tourist()->create(), $this->service, ['stars' => $stars]);
        }
        $ratings->save(User::factory()->tourist()->create(), Service::factory()->create(), ['stars' => 1]);

        $summary = collect($this->actingAs($this->provider->user)->getJson(route('provider.ratings.summary'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->json('data'))->keyBy('service_id');

        $this->assertSame('4.00', $summary[$this->service->id]['avg_rating']);
        $this->assertSame(3, $summary[$this->service->id]['ratings_count']);
        $this->assertSame([0, 1, 0, 0, 2], array_column($summary[$this->service->id]['stars_distribution'], 'count'));
        $this->assertNull($summary[$unrated->id]['avg_rating']);
        $this->assertSame(0, $summary[$unrated->id]['ratings_count']);
    }

    public function test_only_approved_providers_reach_ratings(): void
    {
        $pending = ProviderProfile::factory()->pending()->create();
        $this->getJson(route('provider.ratings.index'))->assertUnauthorized();

        $this->actingAs($pending->user)->getJson(route('provider.ratings.index'))->assertForbidden();
        $this->actingAs(User::factory()->tourist()->create())->getJson(route('provider.ratings.summary'))->assertForbidden();
    }

    private function serviceOf(ProviderProfile $provider, string $name): Service
    {
        return Service::factory()->for($provider, 'provider')->create(['name' => $name]);
    }
}
