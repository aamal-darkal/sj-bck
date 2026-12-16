<?php

namespace Tests\Feature\GroupTrips;

use App\Models\Booking;
use App\Models\Category;
use App\Models\GroupTrip;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Notifications\BookingStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Bookings\BookingTestHelpers;
use Tests\TestCase;

class GroupTripBookingTest extends TestCase
{
    use BookingTestHelpers;
    use RefreshDatabase;

    private ProviderProfile $office;

    private GroupTrip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->office = ProviderProfile::factory()->create([
            'main_category_id' => Category::factory()->create(['offers_group_trips' => true]),
        ]);
        $this->trip = GroupTrip::factory()->create([
            'provider_id' => $this->office->id,
            'start_date' => today()->addDays(10),
            'end_date' => today()->addDays(12),
        ]);
    }

    private function payload(array $changes = []): array
    {
        return ['start_date' => today()->addDays(10)->toDateString(), 'end_date' => today()->addDays(12)->toDateString(), 'persons' => 30, ...$changes];
    }

    private function book(array $changes = [], ?GroupTrip $trip = null)
    {
        return $this->actingAs($this->office->user)
            ->postJson(route('provider.group-trips.bookings.store', $trip ?? $this->trip), $this->payload($changes));
    }

    public function test_an_office_books_a_service_for_its_trip_through_the_booking_flow(): void
    {
        $this->providerAnswers('pending', 'VBP-900');
        $service = $this->bookableService();

        $this->book(['service_id' => $service->id])
            ->assertAccepted()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.group_trip_id', $this->trip->id)
            ->assertJsonPath('data.persons', 30)
            ->assertJsonPath('data.quoted_price', '80.00');

        $booking = Booking::sole();
        $this->assertSame($this->office->user_id, $booking->user_id);
        $this->assertSame($this->trip->id, $booking->group_trip_id);

        $this->actingAs($this->office->user)->getJson(route('provider.group-trips.bookings.index', $this->trip))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $booking->id);
        $this->actingAs($this->office->user)->getJson(route('provider.group-trips.bookings.show', [$this->trip, $booking]))
            ->assertOk()->assertJsonPath('data.status', 'pending');
    }

    public function test_dates_must_be_inside_the_trip_and_persons_up_to_500(): void
    {
        $service = $this->bookableService();

        $this->book(['service_id' => $service->id, 'start_date' => today()->addDays(9)->toDateString()])
            ->assertUnprocessable()->assertJsonValidationErrors('start_date');
        $this->book(['service_id' => $service->id, 'end_date' => today()->addDays(13)->toDateString()])
            ->assertUnprocessable()->assertJsonValidationErrors('start_date');
        $this->book(['service_id' => $service->id, 'persons' => 501])
            ->assertUnprocessable()->assertJsonValidationErrors('persons');

        $this->providerAnswers();
        $this->book(['service_id' => $service->id, 'persons' => 500])->assertAccepted();
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_the_service_must_be_bookable_visible_and_not_the_offices_own(): void
    {
        $unlinked = Service::factory()->create();
        $hidden = $this->bookableService(['is_visible' => false]);
        $own = $this->bookableService([], $this->office);

        foreach ([$unlinked, $hidden, $own] as $service) {
            $this->book(['service_id' => $service->id])->assertUnprocessable()->assertJsonValidationErrors('service_id');
        }

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_a_cancelled_trip_takes_no_bookings(): void
    {
        $this->trip->update(['cancelled_at' => now(), 'cancellation_reason' => 'طارئ']);

        $this->book(['service_id' => $this->bookableService()->id])->assertConflict();
    }

    public function test_an_office_cannot_book_or_read_bookings_for_another_offices_trip(): void
    {
        $service = $this->bookableService();
        $other = ProviderProfile::factory()->create([
            'main_category_id' => $this->office->main_category_id,
        ]);
        $this->providerAnswers();
        $booking = Booking::factory()->withStatus('pending')->create([
            'user_id' => $this->office->user_id, 'service_id' => $service->id, 'group_trip_id' => $this->trip->id,
        ]);

        $this->actingAs($other->user)->postJson(route('provider.group-trips.bookings.store', $this->trip), $this->payload(['service_id' => $service->id]))->assertNotFound();
        $this->actingAs($other->user)->getJson(route('provider.group-trips.bookings.index', $this->trip))->assertNotFound();
        $this->actingAs($other->user)->getJson(route('provider.group-trips.bookings.show', [$this->trip, $booking]))->assertNotFound();
        $this->actingAs($other->user)->postJson(route('provider.group-trips.bookings.cancel', [$this->trip, $booking]))->assertNotFound();

        $mine = GroupTrip::factory()->create(['provider_id' => $this->office->id]);
        $this->actingAs($this->office->user)->getJson(route('provider.group-trips.bookings.show', [$mine, $booking]))->assertNotFound();
    }

    public function test_the_office_cancels_a_booking_of_its_trip(): void
    {
        $this->providerAnswers('pending');
        $booking = Booking::factory()->withStatus('pending')->create([
            'user_id' => $this->office->user_id,
            'service_id' => $this->bookableService()->id,
            'group_trip_id' => $this->trip->id,
        ]);

        $this->actingAs($this->office->user)->postJson(route('provider.group-trips.bookings.cancel', [$this->trip, $booking]))
            ->assertOk()->assertJsonPath('data.status', 'cancel_requested');
    }

    public function test_office_booking_notifications_link_to_the_trip_not_to_the_tourist_page(): void
    {
        $service = $this->bookableService();
        $office = Booking::factory()->withStatus('confirmed')->create([
            'user_id' => $this->office->user_id, 'service_id' => $service->id, 'group_trip_id' => $this->trip->id,
        ]);
        $tourist = Booking::factory()->withStatus('confirmed')->create(['service_id' => $service->id]);

        $officeMail = (new BookingStatusChanged($office))->toMail($this->office->user);
        $touristMail = (new BookingStatusChanged($tourist))->toMail($tourist->user);

        $this->assertStringEndsWith('/provider/group-trips/'.$this->trip->id, $officeMail->actionUrl);
        $this->assertStringEndsWith('/bookings/'.$tourist->id, $touristMail->actionUrl);
        $this->assertSame($this->trip->id, (new BookingStatusChanged($office))->toArray($this->office->user)['group_trip_id']);
    }

    public function test_services_can_be_filtered_to_bookable_ones(): void
    {
        $bookable = $this->bookableService(['name' => 'قابلة للحجز']);
        Service::factory()->create(['name' => 'غير مرتبطة']);

        $this->getJson(route('services.index'))->assertJsonCount(2, 'data');
        $this->getJson(route('services.index', ['bookable' => 1]))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $bookable->id);
    }

    public function test_an_office_answers_the_booking_fields_of_the_provider(): void
    {
        $this->providerAnswers();
        $service = $this->bookableService();
        $service->bookingConfig->update(['booking_fields' => [
            ['key' => 'group_name', 'label' => 'اسم المجموعة', 'type' => 'text', 'required' => true],
        ]]);

        $this->book(['service_id' => $service->id])->assertJsonValidationErrors(['answers.group_name' => 'اسم المجموعة']);
        $this->book(['service_id' => $service->id, 'answers' => ['group_name' => 'x', 'other' => 'y']])->assertJsonValidationErrors('answers');
        $this->assertSame(0, Booking::count());

        $this->book(['service_id' => $service->id, 'answers' => ['group_name' => 'رحلة الربيع']])
            ->assertAccepted()
            ->assertJsonPath('data.answers.0', ['key' => 'group_name', 'label' => 'اسم المجموعة', 'type' => 'text', 'value' => 'رحلة الربيع']);

        $this->assertSame('رحلة الربيع', $this->sentTo('/services/double-room/bookings')->data()['group_name']);
    }
}
