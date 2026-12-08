<?php

namespace Tests\Feature\GroupTrips;

use App\Models\Category;
use App\Models\GroupTrip;
use App\Models\GroupTripRegistration;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Models\UserContact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupTripRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function trip(array $attributes = []): GroupTrip
    {
        return GroupTrip::factory()->create(['capacity' => 10, 'price' => 50, ...$attributes]);
    }

    private function register(User $user, GroupTrip $trip, int $persons)
    {
        return $this->actingAs($user)->putJson(route('group-trips.my-registration.update', $trip), ['persons' => $persons]);
    }

    public function test_tourist_registers_changes_and_cancels_until_the_day_before_the_trip(): void
    {
        $trip = $this->trip();
        $tourist = User::factory()->tourist()->create();

        $this->register($tourist, $trip, 3)->assertCreated()
            ->assertJsonPath('data.persons', 3)
            ->assertJsonPath('data.price_per_person', '50.00')
            ->assertJsonPath('data.total_price', '150.00');

        $this->register($tourist, $trip, 2)->assertOk()->assertJsonPath('data.total_price', '100.00');
        $this->assertSame(1, $trip->registrations()->count());

        $this->actingAs($tourist)->getJson(route('group-trips.my-registration.show', $trip))
            ->assertOk()->assertJsonPath('data.persons', 2);
        $this->actingAs($tourist)->getJson(route('group-trip-registrations.index'))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.trip.seats_left', 8);

        $this->actingAs($tourist)->deleteJson(route('group-trips.my-registration.destroy', $trip))
            ->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->actingAs($tourist)->getJson(route('group-trips.my-registration.show', $trip))->assertJsonPath('data', null);
        $this->assertSame(10, $trip->fresh()->seatsLeft());
    }

    public function test_persons_are_limited_to_one_to_ten(): void
    {
        $trip = $this->trip(['capacity' => 50]);
        $tourist = User::factory()->tourist()->create();

        $this->register($tourist, $trip, 0)->assertUnprocessable()->assertJsonValidationErrors('persons');
        $this->register($tourist, $trip, 11)->assertUnprocessable()->assertJsonValidationErrors('persons');
    }

    public function test_seats_are_counted_and_a_full_trip_refuses_new_registrations(): void
    {
        $trip = $this->trip(['capacity' => 5]);
        $first = User::factory()->tourist()->create();
        $second = User::factory()->tourist()->create();

        $this->register($first, $trip, 4)->assertCreated();
        $this->register($second, $trip, 2)->assertUnprocessable()->assertJsonValidationErrors('persons');
        $this->register($second, $trip, 1)->assertCreated();
        $this->register($first, $trip, 5)->assertUnprocessable();

        $this->assertSame('full', $trip->fresh()->currentStatus());
        $this->register(User::factory()->tourist()->create(), $trip, 1)->assertUnprocessable();
    }

    public function test_a_closed_trip_takes_no_new_persons_but_allows_fewer_or_cancelling(): void
    {
        $trip = $this->trip(['status' => 'closed']);
        $member = User::factory()->tourist()->create();
        GroupTripRegistration::factory()->create(['trip_id' => $trip->id, 'user_id' => $member->id, 'persons' => 3]);

        $this->register(User::factory()->tourist()->create(), $trip, 1)->assertConflict();
        $this->register($member, $trip, 4)->assertConflict();
        $this->register($member, $trip, 2)->assertOk();
        $this->actingAs($member)->deleteJson(route('group-trips.my-registration.destroy', $trip))->assertOk();
    }

    public function test_registration_stops_on_the_day_the_trip_starts_and_on_cancelled_trips(): void
    {
        $tourist = User::factory()->tourist()->create();
        $tomorrow = $this->trip(['start_date' => today()->addDay(), 'end_date' => today()->addDay()]);
        $today = $this->trip(['start_date' => today(), 'end_date' => today()->addDay()]);
        $cancelled = $this->trip(['cancelled_at' => now(), 'cancellation_reason' => 'طارئ']);

        $this->register($tourist, $tomorrow, 1)->assertCreated();
        $this->register($tourist, $today, 1)->assertConflict();
        $this->register($tourist, $cancelled, 1)->assertConflict();

        $registered = GroupTripRegistration::factory()->create(['trip_id' => $today->id, 'user_id' => $tourist->id]);
        $this->actingAs($tourist)->deleteJson(route('group-trips.my-registration.destroy', $today))->assertConflict();
        $this->assertSame('registered', $registered->fresh()->status);
    }

    public function test_a_trip_of_an_unapproved_office_cannot_be_registered_for(): void
    {
        $trip = $this->trip(['provider_id' => ProviderProfile::factory()->pending()->create()->id]);

        $this->register(User::factory()->tourist()->create(), $trip, 1)->assertNotFound();
    }

    public function test_only_tourists_can_register(): void
    {
        $trip = $this->trip();

        $this->register(ProviderProfile::factory()->create()->user, $trip, 1)->assertForbidden();
    }

    public function test_guests_cannot_register(): void
    {
        $this->putJson(route('group-trips.my-registration.update', $this->trip()), ['persons' => 1])->assertUnauthorized();
    }

    public function test_changing_persons_keeps_the_registered_price_per_person(): void
    {
        $trip = $this->trip(['price' => 50]);
        $tourist = User::factory()->tourist()->create();

        $this->register($tourist, $trip, 2)->assertCreated();
        $trip->update(['price' => 80]);

        $this->register($tourist, $trip, 3)->assertOk()
            ->assertJsonPath('data.price_per_person', '50.00')
            ->assertJsonPath('data.total_price', '150.00');
    }

    public function test_registering_again_after_cancelling_reuses_the_row_at_the_current_price(): void
    {
        $trip = $this->trip(['price' => 50]);
        $tourist = User::factory()->tourist()->create();

        $this->register($tourist, $trip, 2)->assertCreated();
        $this->actingAs($tourist)->deleteJson(route('group-trips.my-registration.destroy', $trip))->assertOk();
        $trip->update(['price' => 80]);

        $this->register($tourist, $trip, 2)->assertOk()
            ->assertJsonPath('data.price_per_person', '80.00')
            ->assertJsonPath('data.status', 'registered');
        $this->assertSame(1, $trip->registrations()->count());
    }

    public function test_office_sees_registrants_of_its_own_trip_only(): void
    {
        $office = ProviderProfile::factory()->create([
            'main_category_id' => Category::factory()->create(['offers_group_trips' => true]),
        ]);
        $trip = $this->trip(['provider_id' => $office->id]);
        $tourist = User::factory()->tourist()->create(['name' => 'سلمى', 'email' => 'salma@example.test']);
        UserContact::create(['user_id' => $tourist->id, 'type' => 'phone', 'value' => '+963 11 111 1111', 'is_primary' => false, 'is_public' => false]);
        UserContact::create(['user_id' => $tourist->id, 'type' => 'phone', 'value' => '+963 99 222 2222', 'is_primary' => true, 'is_public' => false]);
        GroupTripRegistration::factory()->create(['trip_id' => $trip->id, 'user_id' => $tourist->id, 'persons' => 2]);
        GroupTripRegistration::factory()->cancelled()->create(['trip_id' => $trip->id]);

        $this->actingAs($office->user)->getJson(route('provider.group-trips.registrations.index', $trip))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'سلمى')
            ->assertJsonPath('data.0.email', 'salma@example.test')
            ->assertJsonPath('data.0.phone', '+963 99 222 2222')
            ->assertJsonPath('data.0.persons', 2);

        $other = ProviderProfile::factory()->create()->user;
        $this->actingAs($other)->getJson(route('provider.group-trips.registrations.index', $trip))->assertNotFound();
    }

    public function test_a_tourist_cannot_see_other_registrations(): void
    {
        $trip = $this->trip();
        GroupTripRegistration::factory()->create(['trip_id' => $trip->id, 'persons' => 2]);
        $stranger = User::factory()->tourist()->create();

        $this->actingAs($stranger)->getJson(route('group-trips.my-registration.show', $trip))->assertJsonPath('data', null);
        $this->actingAs($stranger)->getJson(route('group-trip-registrations.index'))->assertJsonCount(0, 'data');
        $this->actingAs($stranger)->getJson(route('provider.group-trips.registrations.index', $trip))->assertForbidden();
    }
}
