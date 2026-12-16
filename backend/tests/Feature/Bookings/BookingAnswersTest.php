<?php

namespace Tests\Feature\Bookings;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use App\Services\Booking\ProviderBookingClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingAnswersTest extends TestCase
{
    use BookingTestHelpers;
    use RefreshDatabase;

    private User $tourist;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->providerAnswers();
        $this->tourist = $this->tourist();
        $this->service = $this->bookableService();
        $this->service->bookingConfig->update(['booking_fields' => [
            ['key' => 'room_type', 'label' => 'نوع الغرفة', 'type' => 'select', 'required' => true, 'options' => ['single', 'double']],
            ['key' => 'guests_age', 'label' => 'عمر أصغر ضيف', 'type' => 'number', 'required' => false],
            ['key' => 'arrival', 'label' => 'تاريخ الوصول', 'type' => 'date', 'required' => false],
            ['key' => 'wants_breakfast', 'label' => 'إفطار', 'type' => 'boolean', 'required' => true],
            ['key' => 'notes', 'label' => 'ملاحظات', 'type' => 'text', 'required' => false],
        ]]);
    }

    private function book(array $changes = [])
    {
        return $this->actingAs($this->tourist)->postJson(route('bookings.store'), [
            'service_id' => $this->service->id,
            'start_date' => today()->addDays(10)->toDateString(),
            'end_date' => today()->addDays(12)->toDateString(),
            'persons' => 2,
            'answers' => ['room_type' => 'double', 'wants_breakfast' => false],
            ...$changes,
        ]);
    }

    public function test_the_answers_are_saved_as_a_snapshot_and_sent_to_the_provider(): void
    {
        $this->book(['answers' => ['room_type' => 'double', 'wants_breakfast' => false, 'guests_age' => '7', 'notes' => 'طابق علوي']])
            ->assertAccepted()
            ->assertJsonPath('data.answers.0', ['key' => 'room_type', 'label' => 'نوع الغرفة', 'type' => 'select', 'value' => 'double'])
            ->assertJsonPath('data.answers.1.value', 7)
            ->assertJsonPath('data.answers.2.value', false)
            ->assertJsonCount(4, 'data.answers');

        $sent = $this->sentTo('/services/double-room/bookings')->data();

        $this->assertSame('double', $sent['room_type']);
        $this->assertSame(7, $sent['guests_age']);
        $this->assertFalse($sent['wants_breakfast']);
        $this->assertSame('طابق علوي', $sent['notes']);
        $this->assertArrayNotHasKey('arrival', $sent, 'an unanswered optional field is left out');
        $this->assertSame('sara@example.com', $sent['customer_email']);
    }

    public function test_required_fields_types_and_options_are_enforced(): void
    {
        $this->book(['answers' => []])->assertJsonValidationErrors(['answers.room_type' => 'نوع الغرفة', 'answers.wants_breakfast']);

        $this->book(['answers' => ['room_type' => 'suite', 'wants_breakfast' => 'maybe', 'guests_age' => 'old', 'arrival' => '10/10/2027']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['answers.room_type', 'answers.wants_breakfast', 'answers.guests_age', 'answers.arrival']);

        $this->book(['answers' => ['room_type' => 'single', 'wants_breakfast' => true, 'notes' => str_repeat('ا', 501)]])->assertJsonValidationErrors('answers.notes');
        $this->book(['answers' => ['room_type' => 'single', 'wants_breakfast' => true, 'passport' => 'X1']])->assertJsonValidationErrors('answers');

        $this->assertSame(0, Booking::count());
    }

    public function test_a_service_without_extra_fields_books_as_before_and_refuses_answers(): void
    {
        $plain = $this->bookableService(['name' => 'جناح']);
        $plain->bookingConfig->update(['booking_fields' => null]);

        $this->book(['service_id' => $plain->id, 'answers' => null])->assertAccepted()->assertJsonPath('data.answers', []);
        $this->assertNull(Booking::sole()->answers);
        $this->assertSame(['customer_name', 'customer_email', 'start_date', 'end_date', 'persons'], array_keys($this->sentTo('/services/double-room/bookings')->data()));

        $this->book(['service_id' => $plain->id, 'answers' => ['room_type' => 'double']])->assertJsonValidationErrors('answers');
    }

    public function test_changing_the_definition_never_changes_an_existing_booking(): void
    {
        $this->book()->assertAccepted();

        $this->service->bookingConfig->update(['booking_fields' => [
            ['key' => 'room_type', 'label' => 'الغرفة', 'type' => 'text', 'required' => false],
        ]]);

        $booking = Booking::sole()->fresh();
        $this->assertSame('نوع الغرفة', $booking->answers[0]['label']);
        $this->assertSame('select', $booking->answers[0]['type']);

        $this->actingAs($this->tourist)->getJson(route('bookings.show', $booking))->assertJsonPath('data.answers.0.label', 'نوع الغرفة');
    }

    public function test_a_retry_sends_the_saved_answers_even_after_the_definition_changed(): void
    {
        $this->book()->assertAccepted();
        $booking = Booking::sole();

        $this->service->bookingConfig->update(['booking_fields' => null]);
        app(ProviderBookingClient::class)->create($booking);

        $this->assertCount(2, Http::recorded());
        $this->assertSame('double', Http::recorded()->last()[0]->data()['room_type']);
    }

    public function test_the_provider_sees_the_answers_of_its_booking(): void
    {
        $this->book()->assertAccepted();

        $this->actingAs($this->service->provider->user)
            ->getJson(route('provider.bookings.show', Booking::sole()))
            ->assertOk()
            ->assertJsonPath('data.answers.0.value', 'double');
    }
}
