<?php

namespace Tests\Feature\Places;

use App\Models\Governorate;
use App\Models\Interest;
use App\Models\PlaceImage;
use App\Models\PublicPlace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicPlacesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_list_only_active_places(): void
    {
        PublicPlace::factory()->create(['name' => 'قلعة دمشق']);
        PublicPlace::factory()->create(['name' => 'مكان مغلق', 'is_active' => false]);

        $this->getJson(route('places.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'قلعة دمشق')
            ->assertJsonStructure(['data' => [['governorate_name', 'interests', 'main_image_url']], 'meta']);
    }

    public function test_places_are_filtered_by_governorate_interest_search_outdoor_and_free_entry(): void
    {
        $damascus = Governorate::factory()->create();
        $history = Interest::factory()->create();
        $citadel = PublicPlace::factory()->for($damascus)->create(['name' => 'قلعة دمشق', 'is_outdoor' => true, 'entry_price' => 3]);
        $citadel->interests()->attach($history);
        $souq = PublicPlace::factory()->for($damascus)->create(['name' => 'سوق الحميدية', 'is_outdoor' => false, 'entry_price' => 0]);
        PublicPlace::factory()->create(['name' => 'قلعة حلب', 'is_outdoor' => true, 'entry_price' => 5]);

        $ids = fn (array $query): array => collect($this->getJson(route('places.index', $query))->assertOk()->json('data'))->pluck('id')->sort()->values()->all();

        $this->assertSame([$citadel->id, $souq->id], $ids(['governorate_id' => $damascus->id]));
        $this->assertSame([$citadel->id], $ids(['interest_id' => $history->id]));
        $this->assertCount(2, $ids(['search' => 'قلعة']));
        $this->assertSame([$souq->id], $ids(['outdoor' => 0]));
        $this->assertSame([$souq->id], $ids(['free' => 1]));
    }

    public function test_near_limits_to_the_radius_and_sorts_by_distance(): void
    {
        $umayyad = PublicPlace::factory()->create(['name' => 'الجامع الأموي', 'latitude' => 33.5113889, 'longitude' => 36.3066667]);
        $qasioun = PublicPlace::factory()->create(['name' => 'جبل قاسيون', 'latitude' => 33.5458300, 'longitude' => 36.2863900]);
        PublicPlace::factory()->create(['name' => 'قلعة حلب', 'latitude' => 36.1991667, 'longitude' => 37.1625000]);

        $response = $this->getJson(route('places.index', ['near' => '33.5110,36.3060', 'radius_km' => 10]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $umayyad->id)
            ->assertJsonPath('data.1.id', $qasioun->id);

        $this->assertEqualsWithDelta(0.1, $response->json('data.0.distance_km'), 0.1);
        $this->assertEqualsWithDelta(4.4, $response->json('data.1.distance_km'), 0.3);
    }

    public function test_near_must_be_a_coordinate_pair(): void
    {
        $this->getJson(route('places.index', ['near' => 'دمشق']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['near' => 'يجب أن يكون الموقع بصيغة خط العرض,خط الطول.']);
    }

    public function test_place_details_include_hours_interests_and_credited_images(): void
    {
        $place = PublicPlace::factory()->create(['is_always_open' => false, 'main_image' => 'places/x/1.jpg']);
        $place->workingHours()->create(['day_of_week' => 1, 'opens_at' => '09:00', 'closes_at' => '17:00']);
        $place->interests()->attach(Interest::factory()->create(['short_name' => 'تاريخ']));
        PlaceImage::create([
            'place_id' => $place->id,
            'path' => 'places/x/1.jpg',
            'author' => 'Bernard Gagnon',
            'license' => 'CC BY-SA 3.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/3.0',
            'source_url' => 'https://commons.wikimedia.org/wiki/File:x.jpg',
            'sort_order' => 0,
        ]);

        $this->getJson(route('places.show', $place))
            ->assertOk()
            ->assertJsonPath('data.working_hours.0.opens_at', '09:00')
            ->assertJsonPath('data.interests.0.short_name', 'تاريخ')
            ->assertJsonPath('data.images.0.author', 'Bernard Gagnon')
            ->assertJsonPath('data.images.0.license', 'CC BY-SA 3.0')
            ->assertJsonPath('data.main_image_url', Storage::disk('uploads')->url('places/x/1.jpg'));
    }

    public function test_inactive_place_details_are_not_found(): void
    {
        $this->getJson(route('places.show', PublicPlace::factory()->create(['is_active' => false])))->assertNotFound();
    }
}
