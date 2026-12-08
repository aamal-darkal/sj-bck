<?php

namespace Tests\Feature\GroupTrips;

use App\Models\GroupTrip;
use App\Models\GroupTripRegistration;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicGroupTripTest extends TestCase
{
    use RefreshDatabase;

    private function trip(array $attributes = [], ?ProviderProfile $office = null): GroupTrip
    {
        return GroupTrip::factory()->create([
            'provider_id' => ($office ?? ProviderProfile::factory()->create())->id,
            ...$attributes,
        ]);
    }

    public function test_guests_see_open_full_and_closed_trips_with_their_status(): void
    {
        $this->trip(['title' => 'مفتوحة']);
        $full = $this->trip(['title' => 'ممتلئة', 'capacity' => 4]);
        GroupTripRegistration::factory()->create(['trip_id' => $full->id, 'persons' => 4]);
        $this->trip(['title' => 'مغلقة', 'status' => 'closed']);

        $statuses = collect($this->getJson(route('group-trips.index'))->assertOk()->json('data'))
            ->pluck('status', 'title');

        $this->assertCount(3, $statuses);
        $this->assertSame('full', $statuses['ممتلئة']);
        $this->assertSame('closed', $statuses['مغلقة']);
        $this->assertSame('open', $statuses['مفتوحة']);
    }

    public function test_status_filter_matches_the_shown_status(): void
    {
        $this->trip(['title' => 'مفتوحة']);
        $full = $this->trip(['title' => 'ممتلئة', 'capacity' => 2]);
        GroupTripRegistration::factory()->create(['trip_id' => $full->id, 'persons' => 2]);
        GroupTripRegistration::factory()->cancelled()->create(['trip_id' => $this->trip(['title' => 'ألغي حجزها'])->id, 'persons' => 20]);
        $this->trip(['title' => 'مغلقة', 'status' => 'closed']);
        $this->trip(['title' => 'بدأت', 'start_date' => today()->subDay(), 'end_date' => today()->addDay()]);

        foreach (['open' => ['مفتوحة', 'ألغي حجزها'], 'full' => ['ممتلئة'], 'closed' => ['مغلقة', 'بدأت']] as $status => $titles) {
            $found = collect($this->getJson(route('group-trips.index', ['status' => $status]))->assertOk()->json('data'))->pluck('title')->sort()->values()->all();
            $expected = collect($titles)->sort()->values()->all();
            $this->assertSame($expected, $found, $status);
        }

        $this->getJson(route('group-trips.index', ['status' => 'cancelled']))->assertUnprocessable();
    }

    public function test_cancelled_finished_and_unapproved_office_trips_are_not_listed(): void
    {
        $this->trip(['title' => 'ظاهرة']);
        $this->trip(['title' => 'ملغاة', 'cancelled_at' => now(), 'cancellation_reason' => 'طارئ']);
        $this->trip(['title' => 'منتهية', 'start_date' => today()->subDays(5), 'end_date' => today()->subDays(3)]);
        $this->trip(['title' => 'مكتب معلق'], ProviderProfile::factory()->pending()->create());
        $this->trip(['title' => 'مكتب محظور'], ProviderProfile::factory()->create(['user_id' => User::factory()->provider()->create(['status' => 'blocked'])]));

        $this->getJson(route('group-trips.index'))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'ظاهرة');
    }

    public function test_listing_filters_by_dates_and_search(): void
    {
        $this->trip(['title' => 'رحلة تدمر', 'start_date' => today()->addDays(5), 'end_date' => today()->addDays(6)]);
        $this->trip(['title' => 'رحلة اللاذقية', 'start_date' => today()->addDays(40), 'end_date' => today()->addDays(42)]);

        $this->getJson(route('group-trips.index', ['from' => today()->addDays(30)->toDateString()]))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'رحلة اللاذقية');
        $this->getJson(route('group-trips.index', ['search' => 'تدمر']))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'رحلة تدمر');
    }

    public function test_detail_shows_the_trip_without_registrant_data_and_hides_unapproved_offices(): void
    {
        $trip = $this->trip();
        GroupTripRegistration::factory()->create(['trip_id' => $trip->id, 'persons' => 3]);

        $response = $this->getJson(route('group-trips.show', $trip))->assertOk()
            ->assertJsonPath('data.registered_persons', 3)
            ->assertJsonPath('data.seats_left', 17)
            ->assertJsonPath('data.provider.id', $trip->provider_id);
        $this->assertStringNotContainsString('registrations', json_encode($response->json()));
        $this->assertStringNotContainsString('@', json_encode($response->json()));

        $hidden = $this->trip([], ProviderProfile::factory()->pending()->create());
        $this->getJson(route('group-trips.show', $hidden))->assertNotFound();
    }
}
