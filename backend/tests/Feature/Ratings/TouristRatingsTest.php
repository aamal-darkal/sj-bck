<?php

namespace Tests\Feature\Ratings;

use App\Models\ProviderProfile;
use App\Models\PublicPlace;
use App\Models\Rating;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TouristRatingsTest extends TestCase
{
    use RefreshDatabase;

    private User $tourist;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tourist = User::factory()->tourist()->create();
    }

    public function test_a_tourist_rates_a_place_and_the_aggregates_follow(): void
    {
        $place = PublicPlace::factory()->create();
        Rating::factory()->forPlace($place)->create(['stars' => 2]);

        $this->actingAs($this->tourist)->putJson(route('places.my-rating.update', $place), ['stars' => 5, 'comment' => 'مكان رائع'])
            ->assertCreated()
            ->assertJsonPath('data.stars', 5)
            ->assertJsonPath('data.comment', 'مكان رائع')
            ->assertJsonPath('data.hidden_by_admin', false);

        $this->assertSame(['3.50', 2], [$place->fresh()->avg_rating, $place->fresh()->ratings_count]);
    }

    public function test_rating_again_updates_the_same_rating(): void
    {
        $service = Service::factory()->create();

        $this->actingAs($this->tourist)->putJson(route('services.my-rating.update', $service), ['stars' => 2])->assertCreated();
        $this->actingAs($this->tourist)->putJson(route('services.my-rating.update', $service), ['stars' => 4, 'comment' => null])->assertOk();

        $this->assertSame(1, Rating::count());
        $this->assertSame(['4.00', 1], [$service->fresh()->avg_rating, $service->fresh()->ratings_count]);
    }

    public function test_a_concurrent_first_rating_turns_into_an_update(): void
    {
        $place = PublicPlace::factory()->create();
        $racer = true;

        Rating::creating(function (Rating $rating) use (&$racer): void {
            if ($racer) {
                $racer = false;
                DB::table('ratings')->insert(['user_id' => $rating->user_id, 'place_id' => $rating->place_id, 'stars' => 1]);
            }
        });

        $this->actingAs($this->tourist)->putJson(route('places.my-rating.update', $place), ['stars' => 5])
            ->assertSuccessful()
            ->assertJsonPath('data.stars', 5);

        $this->assertFalse($racer);
        $this->assertSame(1, Rating::count());
        $this->assertSame(['5.00', 1], [$place->fresh()->avg_rating, $place->fresh()->ratings_count]);
    }

    public function test_rating_does_not_touch_the_place_update_time(): void
    {
        $place = PublicPlace::factory()->create(['updated_at' => now()->subDay()]);

        $this->actingAs($this->tourist)->putJson(route('places.my-rating.update', $place), ['stars' => 4])->assertCreated();

        $this->assertTrue($place->fresh()->updated_at->equalTo($place->updated_at));
    }

    public function test_stars_and_comment_are_validated(): void
    {
        $place = PublicPlace::factory()->create();

        foreach ([['stars' => 0], ['stars' => 6], ['stars' => 'خمس'], ['stars' => 4, 'comment' => str_repeat('أ', 1001)]] as $payload) {
            $this->actingAs($this->tourist)->putJson(route('places.my-rating.update', $place), $payload)
                ->assertUnprocessable();
        }

        $this->assertSame(0, Rating::count());
    }

    public function test_only_active_tourists_can_rate(): void
    {
        $place = PublicPlace::factory()->create();
        $url = route('places.my-rating.update', $place);

        $this->putJson($url, ['stars' => 5])->assertUnauthorized();
        $this->actingAs(User::factory()->provider()->create())->putJson($url, ['stars' => 5])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->putJson($url, ['stars' => 5])->assertForbidden();
        $this->actingAs(User::factory()->tourist()->create(['status' => 'blocked']))->putJson($url, ['stars' => 5])->assertForbidden();

        $this->assertSame(0, Rating::count());
    }

    public function test_unavailable_targets_cannot_be_rated(): void
    {
        $targets = [
            route('places.my-rating.update', PublicPlace::factory()->create(['is_active' => false])),
            route('services.my-rating.update', Service::factory()->create(['is_visible' => false])),
            route('services.my-rating.update', $this->serviceOf(ProviderProfile::factory()->pending()->create())),
            route('services.my-rating.update', $this->serviceOf($this->blockedProvider())),
        ];

        foreach ($targets as $url) {
            $this->actingAs($this->tourist)->putJson($url, ['stars' => 5])->assertNotFound();
        }

        $this->assertSame(0, Rating::count());
    }

    public function test_the_own_rating_stays_readable_and_deletable_after_the_place_is_deactivated(): void
    {
        $place = PublicPlace::factory()->create();
        Rating::factory()->forPlace($place)->create(['stars' => 2]);
        $this->actingAs($this->tourist)->putJson(route('places.my-rating.update', $place), ['stars' => 4, 'comment' => 'جميل'])->assertCreated();
        $place->update(['is_active' => false]);

        $this->actingAs($this->tourist)->putJson(route('places.my-rating.update', $place), ['stars' => 1])->assertNotFound();
        $this->actingAs($this->tourist)->getJson(route('places.my-rating.show', $place))
            ->assertOk()
            ->assertJsonPath('data.stars', 4)
            ->assertJsonPath('data.comment', 'جميل');

        $this->actingAs($this->tourist)->deleteJson(route('places.my-rating.destroy', $place))->assertNoContent();

        $this->assertSame(['2.00', 1], [$place->fresh()->avg_rating, $place->fresh()->ratings_count]);
    }

    public function test_the_own_rating_stays_deletable_after_the_service_is_hidden(): void
    {
        $service = Service::factory()->create();
        $this->actingAs($this->tourist)->putJson(route('services.my-rating.update', $service), ['stars' => 5])->assertCreated();
        $service->update(['is_visible' => false]);

        $this->actingAs($this->tourist)->getJson(route('services.my-rating.show', $service))->assertJsonPath('data.stars', 5);
        $this->actingAs($this->tourist)->deleteJson(route('services.my-rating.destroy', $service))->assertNoContent();

        $this->assertSame(0, Rating::count());
        $this->assertSame(0, $service->fresh()->ratings_count);
    }

    public function test_without_a_rating_show_returns_null_and_delete_returns_404(): void
    {
        $place = PublicPlace::factory()->create();
        Rating::factory()->forPlace($place)->create();

        $this->actingAs($this->tourist)->getJson(route('places.my-rating.show', $place))->assertOk()->assertJsonPath('data', null);
        $this->actingAs($this->tourist)->deleteJson(route('places.my-rating.destroy', $place))->assertNotFound();

        $this->assertSame(1, Rating::count());
    }

    public function test_public_lists_show_first_names_only(): void
    {
        $place = PublicPlace::factory()->create();
        $author = User::factory()->tourist()->create(['name' => 'عبد الله الحسن']);
        Rating::factory()->forPlace($place)->for($author)->create(['stars' => 5, 'comment' => 'رائع']);

        $response = $this->getJson(route('places.ratings.index', $place))
            ->assertOk()
            ->assertJsonPath('data.0.author_first_name', 'عبد الله')
            ->assertJsonPath('data.0.comment', 'رائع');

        $this->assertStringNotContainsString($author->email, json_encode($response->json(), JSON_UNESCAPED_UNICODE));
        $this->assertStringNotContainsString('الحسن', json_encode($response->json(), JSON_UNESCAPED_UNICODE));
        $this->assertArrayNotHasKey('user_id', $response->json('data.0'));
    }

    public function test_public_lists_of_unavailable_targets_are_not_found(): void
    {
        $this->getJson(route('places.ratings.index', PublicPlace::factory()->create(['is_active' => false])))->assertNotFound();
        $this->getJson(route('services.ratings.index', Service::factory()->create(['is_visible' => false])))->assertNotFound();
        $this->getJson(route('services.ratings.index', $this->serviceOf(ProviderProfile::factory()->pending()->create())))->assertNotFound();
        $this->getJson(route('services.ratings.index', $this->serviceOf($this->blockedProvider())))->assertNotFound();
        $this->getJson(route('services.ratings.index', Service::factory()->create()))->assertOk();
    }

    public function test_a_hidden_comment_is_left_out_publicly_but_shown_to_its_author(): void
    {
        $service = Service::factory()->create();
        $rating = Rating::factory()->forService($service)->for($this->tourist)->create(['comment' => 'تعليق مسيء']);
        $rating->forceFill(['hidden_at' => now()])->save();

        $this->getJson(route('services.ratings.index', $service))
            ->assertJsonPath('data.0.comment', null)
            ->assertJsonPath('data.0.comment_hidden', true);

        $this->actingAs($this->tourist)->putJson(route('services.my-rating.update', $service), ['stars' => 3, 'comment' => 'تعليق معدّل'])
            ->assertJsonPath('data.comment', 'تعليق معدّل')
            ->assertJsonPath('data.hidden_by_admin', true);

        $this->assertNotNull($rating->fresh()->hidden_at);
    }

    public function test_first_names_keep_compound_arabic_names(): void
    {
        $names = [
            'محمد علي' => 'محمد',
            'عبد الرحمن خالد' => 'عبد الرحمن',
            'عبدالله سعيد' => 'عبدالله',
            'أبو بكر الصديق' => 'أبو بكر',
            'ليلى' => 'ليلى',
            '  مروان   حسن ' => 'مروان',
        ];

        foreach ($names as $name => $first) {
            $this->assertSame($first, (new User(['name' => $name]))->firstName());
        }
    }

    private function serviceOf(ProviderProfile $provider): Service
    {
        return Service::factory()->for($provider, 'provider')->create();
    }

    private function blockedProvider(): ProviderProfile
    {
        return ProviderProfile::factory()->for(User::factory()->provider()->create(['status' => 'blocked']))->create();
    }
}
