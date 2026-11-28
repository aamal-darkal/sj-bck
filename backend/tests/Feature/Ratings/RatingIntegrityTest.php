<?php

namespace Tests\Feature\Ratings;

use App\Models\Complaint;
use App\Models\PublicPlace;
use App\Models\Rating;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class RatingIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_rating_needs_exactly_one_target(): void
    {
        $place = PublicPlace::factory()->create();
        $service = Service::factory()->create();

        foreach ([['place_id' => $place->id, 'service_id' => $service->id], ['place_id' => null, 'service_id' => null]] as $targets) {
            try {
                Rating::factory()->create($targets);
                $this->fail('A rating with both or no targets was saved.');
            } catch (LogicException) {
                $this->assertSame(0, Rating::count());
            }
        }
    }

    public function test_a_tourist_rates_a_place_only_once(): void
    {
        $tourist = User::factory()->tourist()->create();
        $place = PublicPlace::factory()->create();
        Rating::factory()->forPlace($place)->for($tourist)->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Rating::factory()->forPlace($place)->for($tourist)->create();
    }

    public function test_a_tourist_rates_a_service_only_once(): void
    {
        $tourist = User::factory()->tourist()->create();
        $service = Service::factory()->create();
        Rating::factory()->forService($service)->for($tourist)->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Rating::factory()->forService($service)->for($tourist)->create();
    }

    public function test_unrated_places_and_services_have_no_average(): void
    {
        $place = PublicPlace::factory()->create();
        $service = Service::factory()->create();

        $this->getJson(route('places.show', $place))
            ->assertJsonPath('data.avg_rating', null)
            ->assertJsonPath('data.ratings_count', 0);

        $this->getJson(route('services.show', $service))
            ->assertJsonPath('data.avg_rating', null)
            ->assertJsonPath('data.ratings_count', 0);
    }

    public function test_rated_places_show_their_average_and_count(): void
    {
        $place = PublicPlace::factory()->create();
        $place->forceFill(['avg_rating' => 4.5, 'ratings_count' => 2])->save();

        $this->getJson(route('places.show', $place))
            ->assertJsonPath('data.avg_rating', '4.50')
            ->assertJsonPath('data.ratings_count', 2);
    }

    public function test_a_complaint_takes_its_provider_from_the_service(): void
    {
        $service = Service::factory()->create();

        $complaint = Complaint::factory()->forService($service)->create();

        $this->assertSame($service->provider_id, $complaint->provider_id);
        $this->assertSame($service->provider_id, Complaint::factory()->create(['service_id' => $service->id])->provider_id);
    }

    public function test_a_service_with_complaints_cannot_be_deleted(): void
    {
        $service = Service::factory()->create();
        Complaint::factory()->forService($service)->create();

        $this->actingAs($service->provider->user)->deleteJson(route('provider.services.destroy', $service))
            ->assertConflict();

        $this->assertModelExists($service);
    }
}
