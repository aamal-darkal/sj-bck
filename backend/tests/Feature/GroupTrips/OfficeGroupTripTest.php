<?php

namespace Tests\Feature\GroupTrips;

use App\Models\Booking;
use App\Models\Category;
use App\Models\GroupTrip;
use App\Models\GroupTripRegistration;
use App\Models\ProviderProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficeGroupTripTest extends TestCase
{
    use RefreshDatabase;

    private function office(array $attributes = []): ProviderProfile
    {
        return ProviderProfile::factory()->create([
            'main_category_id' => Category::factory()->create(['offers_group_trips' => true]),
            ...$attributes,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'رحلة إلى تدمر',
            'program' => 'يوم كامل في المدينة الأثرية.',
            'start_date' => today()->addDays(10)->toDateString(),
            'end_date' => today()->addDays(11)->toDateString(),
            'price' => 45.5,
            'capacity' => 20,
            ...$overrides,
        ];
    }

    public function test_office_creates_lists_shows_and_updates_its_trip(): void
    {
        $office = $this->office();

        $id = $this->actingAs($office->user)
            ->postJson(route('provider.group-trips.store'), $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.price', '45.50')
            ->assertJsonPath('data.seats_left', 20)
            ->json('data.id');

        $this->actingAs($office->user)->getJson(route('provider.group-trips.index'))
            ->assertOk()->assertJsonCount(1, 'data');

        $this->actingAs($office->user)->putJson(route('provider.group-trips.update', $id), $this->payload(['title' => 'تدمر وحمص', 'capacity' => 30]))
            ->assertOk()
            ->assertJsonPath('data.title', 'تدمر وحمص')
            ->assertJsonPath('data.seats_left', 30);

        $this->actingAs($office->user)->getJson(route('provider.group-trips.show', $id))->assertOk();
    }

    public function test_trip_input_is_validated(): void
    {
        $this->actingAs($this->office()->user)
            ->postJson(route('provider.group-trips.store'), $this->payload([
                'start_date' => today()->toDateString(),
                'end_date' => today()->subDay()->toDateString(),
                'price' => -1,
                'capacity' => 0,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_date', 'end_date', 'price', 'capacity']);
    }

    public function test_only_approved_offices_of_a_category_that_offers_group_trips_can_publish(): void
    {
        $other = ProviderProfile::factory()->create();
        $pending = $this->office(['account_status' => 'pending']);

        $this->actingAs($other->user)->postJson(route('provider.group-trips.store'), $this->payload())->assertForbidden();
        $this->actingAs($other->user)->getJson(route('provider.group-trips.index'))->assertForbidden();
        $this->actingAs($pending->user)->postJson(route('provider.group-trips.store'), $this->payload())->assertForbidden();
        $this->assertDatabaseCount('group_trips', 0);
    }

    public function test_an_office_cannot_reach_another_offices_trip(): void
    {
        $trip = GroupTrip::factory()->create(['provider_id' => $this->office()->id]);
        $intruder = $this->office()->user;

        $this->actingAs($intruder)->getJson(route('provider.group-trips.show', $trip))->assertNotFound();
        $this->actingAs($intruder)->putJson(route('provider.group-trips.update', $trip), $this->payload())->assertNotFound();
        $this->actingAs($intruder)->patchJson(route('provider.group-trips.status.update', $trip), ['status' => 'closed'])->assertNotFound();
        $this->actingAs($intruder)->postJson(route('provider.group-trips.cancel', $trip), ['reason' => 'x'])->assertNotFound();
        $this->actingAs($intruder)->deleteJson(route('provider.group-trips.destroy', $trip))->assertNotFound();

        $this->assertSame('open', $trip->fresh()->status);
    }

    public function test_capacity_cannot_drop_below_registered_persons_and_dates_lock_after_registration(): void
    {
        $office = $this->office();
        $trip = GroupTrip::factory()->create(['provider_id' => $office->id, 'capacity' => 20]);
        GroupTripRegistration::factory()->create(['trip_id' => $trip->id, 'persons' => 8]);

        $this->actingAs($office->user)
            ->putJson(route('provider.group-trips.update', $trip), $this->payload([
                'start_date' => $trip->start_date->toDateString(),
                'end_date' => $trip->end_date->toDateString(),
                'capacity' => 7,
            ]))
            ->assertUnprocessable()->assertJsonValidationErrors('capacity');

        $this->actingAs($office->user)
            ->putJson(route('provider.group-trips.update', $trip), $this->payload([
                'start_date' => $trip->start_date->addDay()->toDateString(),
                'end_date' => $trip->end_date->addDay()->toDateString(),
                'capacity' => 8,
            ]))
            ->assertUnprocessable()->assertJsonValidationErrors('start_date');
    }

    public function test_a_started_trip_cannot_be_edited_or_closed(): void
    {
        $office = $this->office();
        $trip = GroupTrip::factory()->create([
            'provider_id' => $office->id,
            'start_date' => today()->subDay(),
            'end_date' => today()->addDay(),
        ]);

        $this->actingAs($office->user)->putJson(route('provider.group-trips.update', $trip), $this->payload())->assertConflict();
        $this->actingAs($office->user)->patchJson(route('provider.group-trips.status.update', $trip), ['status' => 'closed'])->assertConflict();
    }

    public function test_office_closes_and_reopens_registration(): void
    {
        $office = $this->office();
        $trip = GroupTrip::factory()->create(['provider_id' => $office->id]);

        $this->actingAs($office->user)->patchJson(route('provider.group-trips.status.update', $trip), ['status' => 'closed'])
            ->assertOk()->assertJsonPath('data.status', 'closed');
        $this->actingAs($office->user)->patchJson(route('provider.group-trips.status.update', $trip), ['status' => 'open'])
            ->assertOk()->assertJsonPath('data.status', 'open');
        $this->actingAs($office->user)->patchJson(route('provider.group-trips.status.update', $trip), ['status' => 'full'])
            ->assertUnprocessable();
    }

    public function test_a_trip_with_no_active_booking_can_be_cancelled_with_a_reason(): void
    {
        $office = $this->office();
        $trip = GroupTrip::factory()->create(['provider_id' => $office->id]);
        Booking::factory()->withStatus('cancelled')->create(['group_trip_id' => $trip->id]);

        $this->actingAs($office->user)->postJson(route('provider.group-trips.cancel', $trip), [])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');

        $this->actingAs($office->user)->postJson(route('provider.group-trips.cancel', $trip), ['reason' => 'ظروف طارئة'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.cancellation_reason', 'ظروف طارئة');
    }

    public function test_a_trip_with_an_active_booking_cannot_be_cancelled_only_closed(): void
    {
        $office = $this->office();
        $trip = GroupTrip::factory()->create(['provider_id' => $office->id]);
        Booking::factory()->withStatus('confirmed')->create(['group_trip_id' => $trip->id]);

        $this->actingAs($office->user)->postJson(route('provider.group-trips.cancel', $trip), ['reason' => 'ظروف'])
            ->assertConflict();

        $this->assertNull($trip->fresh()->cancelled_at);

        $this->actingAs($office->user)->patchJson(route('provider.group-trips.status.update', $trip), ['status' => 'closed'])
            ->assertOk()->assertJsonPath('data.status', 'closed');
    }

    public function test_only_a_trip_without_registrations_or_bookings_can_be_deleted(): void
    {
        $office = $this->office();
        $empty = GroupTrip::factory()->create(['provider_id' => $office->id]);
        $registered = GroupTrip::factory()->create(['provider_id' => $office->id]);
        GroupTripRegistration::factory()->create(['trip_id' => $registered->id]);

        $this->actingAs($office->user)->deleteJson(route('provider.group-trips.destroy', $empty))->assertNoContent();
        $this->actingAs($office->user)->deleteJson(route('provider.group-trips.destroy', $registered))->assertConflict();
        $this->assertModelMissing($empty);
        $this->assertModelExists($registered);
    }
}
