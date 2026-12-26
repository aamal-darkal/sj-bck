<?php

namespace Tests\Feature\Map;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\Interest;
use App\Models\ProviderProfile;
use App\Models\PublicPlace;
use App\Models\Service;
use App\Models\ServiceTemplate;
use App\Models\SubCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapPointsTest extends TestCase
{
    use RefreshDatabase;

    private function provider(array $attributes = [], array $service = []): ProviderProfile
    {
        $provider = ProviderProfile::factory()->create(['latitude' => 33.5100, 'longitude' => 36.3000, ...$attributes]);
        Service::factory()->for($provider, 'provider')->for(ServiceTemplate::factory()->for($provider->mainCategory), 'template')->create($service);

        return $provider;
    }

    private function place(array $attributes = []): PublicPlace
    {
        return PublicPlace::factory()->create(['latitude' => 33.5100, 'longitude' => 36.3000, ...$attributes]);
    }

    /**
     * @return array<int, string> "place:1" / "provider:2", in response order
     */
    private function points(array $query = []): array
    {
        return collect($this->getJson(route('map.points', $query))->assertOk()->json('data'))
            ->map(fn (array $point): string => "{$point['type']}:{$point['id']}")
            ->all();
    }

    public function test_guests_get_active_places_and_visible_located_providers_with_a_light_payload(): void
    {
        $place = $this->place(['name' => 'قلعة دمشق']);
        $place->interests()->attach(Interest::factory()->create(['short_name' => 'تاريخ']));
        $this->place(['is_active' => false]);
        $provider = $this->provider(['business_name' => 'فندق الياسمين']);
        Service::factory()->for($provider, 'provider')->for(ServiceTemplate::factory()->for($provider->mainCategory), 'template')->create();
        $this->provider(service: ['is_visible' => false]);
        $this->provider(['latitude' => null, 'longitude' => null]);
        $this->provider(['account_status' => 'pending']);

        $response = $this->getJson(route('map.points'))->assertOk();

        $this->assertEqualsCanonicalizing(["place:{$place->id}", "provider:{$provider->id}"], $this->points());
        $response->assertJsonPath('meta.truncated', false)
            ->assertJsonStructure(['data' => [['id', 'type', 'name', 'latitude', 'longitude', 'avg_rating', 'ratings_count', 'tags']]]);
        $this->assertSame(['تاريخ'], collect($response->json('data'))->firstWhere('type', 'place')['tags']);
        $this->assertSame(33.51, collect($response->json('data'))->firstWhere('type', 'place')['latitude']);
    }

    public function test_type_limits_the_kinds_returned(): void
    {
        $place = $this->place();
        $provider = $this->provider();

        $this->assertSame(["place:{$place->id}"], $this->points(['type' => 'places']));
        $this->assertSame(["provider:{$provider->id}"], $this->points(['type' => 'services']));
        $this->assertCount(2, $this->points(['type' => 'both']));
        $this->getJson(route('map.points', ['type' => 'hotels']))->assertUnprocessable()->assertJsonValidationErrors('type');
    }

    public function test_bounds_keep_only_points_inside_the_visible_area(): void
    {
        $inside = $this->place(['latitude' => 33.51, 'longitude' => 36.30]);
        $this->place(['latitude' => 36.20, 'longitude' => 37.15]);
        $provider = $this->provider(['latitude' => 33.52, 'longitude' => 36.31]);
        $this->provider(['latitude' => 34.73, 'longitude' => 36.71]);

        $this->assertEqualsCanonicalizing(
            ["place:{$inside->id}", "provider:{$provider->id}"],
            $this->points(['bounds' => '33.4,36.2,33.6,36.4']),
        );
    }

    public function test_bounds_must_be_well_formed_and_ordered(): void
    {
        $this->getJson(route('map.points', ['bounds' => '33.4,36.2,33.6']))->assertUnprocessable()->assertJsonValidationErrors('bounds');
        $this->getJson(route('map.points', ['bounds' => '33.6,36.2,33.4,36.4']))->assertUnprocessable()->assertJsonValidationErrors('bounds');
        $this->getJson(route('map.points', ['bounds' => '33.4,36.4,33.6,36.2']))->assertUnprocessable()->assertJsonValidationErrors('bounds');
    }

    public function test_near_and_bounds_together_must_both_match_and_near_sorts_by_distance(): void
    {
        $close = $this->place(['latitude' => 33.5120, 'longitude' => 36.3070]);
        $farther = $this->provider(['latitude' => 33.5500, 'longitude' => 36.2900]);
        $this->place(['latitude' => 33.5125, 'longitude' => 36.3075, 'is_active' => false]);
        $outsideBounds = $this->place(['latitude' => 33.5300, 'longitude' => 36.5000]);

        $near = ['near' => '33.5110,36.3060', 'radius_km' => 30];

        $this->assertSame(["place:{$close->id}", "provider:{$farther->id}"], $this->points($near + ['bounds' => '33.4,36.2,33.7,36.4']));
        $this->assertSame(["place:{$close->id}", "provider:{$farther->id}", "place:{$outsideBounds->id}"], $this->points($near));
        $this->assertSame(["place:{$close->id}"], $this->points(['near' => '33.5110,36.3060', 'radius_km' => 2, 'bounds' => '33.4,36.2,33.7,36.4']));
    }

    public function test_place_filters_apply_to_places_and_leave_providers_out(): void
    {
        $damascus = Governorate::factory()->create();
        $history = Interest::factory()->create();
        $citadel = $this->place(['governorate_id' => $damascus->id, 'is_outdoor' => true, 'entry_price' => 3]);
        $citadel->interests()->attach($history);
        $souq = $this->place(['governorate_id' => $damascus->id, 'is_outdoor' => false, 'entry_price' => 0]);
        $this->place(['name' => 'مكان آخر']);
        $this->provider();
        $hotel = $this->provider(['governorate_id' => $damascus->id]);

        $this->assertEqualsCanonicalizing(["place:{$citadel->id}", "place:{$souq->id}", "provider:{$hotel->id}"], $this->points(['governorate_id' => $damascus->id]));
        $this->assertSame(["place:{$citadel->id}"], $this->points(['interest_id' => $history->id, 'type' => 'places']));
        $this->assertSame(["place:{$souq->id}"], $this->points(['governorate_id' => $damascus->id, 'free' => 1]));
        $this->assertSame(["place:{$souq->id}"], $this->points(['governorate_id' => $damascus->id, 'outdoor' => 0]));
    }

    public function test_service_filters_apply_to_providers_and_leave_places_out(): void
    {
        $hotels = Category::factory()->create();
        $heritage = SubCategory::factory()->for($hotels)->create();
        $hotel = $this->provider(['main_category_id' => $hotels->id, 'business_name' => 'فندق الياسمين'], ['name' => 'غرفة']);
        $hotel->subCategories()->attach($heritage);
        $this->provider(['main_category_id' => $hotels->id, 'business_name' => 'فندق آخر'], ['name' => 'كشف طبي']);
        $this->place();

        $this->assertCount(2, $this->points(['category_id' => $hotels->id]));
        $this->assertSame(["provider:{$hotel->id}"], $this->points(['sub_category_id' => $heritage->id]));
        $this->assertSame(["provider:{$hotel->id}"], $this->points(['search' => 'غرفة']));
        $this->assertSame(["provider:{$hotel->id}"], $this->points(['search' => 'الياسمين', 'type' => 'services']));
        $this->assertSame([], $this->points(['bookable' => 1]));
    }

    public function test_search_applies_to_both_kinds_and_mixed_kind_filters_return_nothing(): void
    {
        $place = $this->place(['name' => 'قلعة دمشق']);
        $provider = $this->provider(['business_name' => 'مكتب جولات'], ['name' => 'جولة في قلعة دمشق']);
        $this->place(['name' => 'سوق']);

        $this->assertEqualsCanonicalizing(["place:{$place->id}", "provider:{$provider->id}"], $this->points(['search' => 'قلعة']));
        $this->assertSame([], $this->points(['free' => 1, 'bookable' => 1]));
    }

    public function test_the_result_is_capped_and_marked_truncated(): void
    {
        $governorate = Governorate::factory()->create();
        PublicPlace::factory()->for($governorate)->count(301)->create(['latitude' => 33.5, 'longitude' => 36.3]);

        $response = $this->getJson(route('map.points'))->assertOk();

        $response->assertJsonCount(300, 'data')->assertJsonPath('meta.truncated', true)->assertJsonPath('meta.limit', 300);
    }
}
