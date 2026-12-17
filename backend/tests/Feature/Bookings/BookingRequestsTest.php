<?php

namespace Tests\Feature\Bookings;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\Service;
use App\Models\ServiceTemplate;
use App\Models\User;
use App\Notifications\BookingReceived;
use App\Notifications\BookingStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingRequestsTest extends TestCase
{
    use BookingTestHelpers;
    use RefreshDatabase;

    private User $tourist;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->tourist = $this->tourist();
    }

    private function payload(array $changes = []): array
    {
        return ['start_date' => today()->addDays(10)->toDateString(), 'end_date' => today()->addDays(12)->toDateString(), 'persons' => 2, ...$changes];
    }

    private function book(array $changes = [])
    {
        return $this->actingAs($this->tourist)->postJson(route('bookings.store'), $this->payload($changes));
    }

    public function test_a_tourist_books_a_linked_service_and_the_request_reaches_the_provider(): void
    {
        $this->providerAnswers('pending', 'VBP-777');
        $service = $this->bookableService();

        $response = $this->book(['service_id' => $service->id])
            ->assertAccepted()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.external_reference', 'VBP-777')
            ->assertJsonPath('data.quoted_price', '80.00')
            ->assertJsonPath('data.history.0.to_status', 'sending')
            ->assertJsonPath('data.history.1.to_status', 'pending')
            ->assertJsonPath('data.can_cancel', true);

        $response->assertDontSee('secret-provider-token');
        $booking = Booking::sole();
        $request = $this->sentTo('/services/double-room/bookings');

        $this->assertSame('https://vbp.test/providers/beit-alward/services/double-room/bookings', $request->url());
        $this->assertSame('Bearer secret-provider-token', $request->header('Authorization')[0]);
        $this->assertSame($booking->idempotency_key, $request->header('Idempotency-Key')[0]);
        $this->assertSame([
            'customer_name' => 'سارة الأحمد',
            'customer_email' => 'sara@example.com',
            'start_date' => $this->payload()['start_date'],
            'end_date' => $this->payload()['end_date'],
            'persons' => 2,
        ], $request->data());
        $this->assertTrue($booking->next_poll_at->between(now()->addMinutes(4), now()->addMinutes(6)));

        Notification::assertSentTo($service->provider->user, BookingReceived::class);
        Notification::assertSentTo($this->tourist, BookingStatusChanged::class);
    }

    public function test_the_tourists_primary_phone_is_sent_when_the_service_asks_for_it(): void
    {
        $this->providerAnswers();
        $service = $this->bookableService();
        $service->bookingConfig->update(['request_schema' => [...$service->bookingConfig->request_schema, 'customer_phone' => 'string']]);
        $this->tourist->contacts()->createMany([
            ['type' => 'phone', 'value' => '+963 11 222 3333', 'is_primary' => false],
            ['type' => 'whatsapp', 'value' => '+963 999 000 111', 'is_primary' => true],
            ['type' => 'phone', 'value' => '+963 944 123 456', 'is_primary' => true],
        ]);

        $this->book(['service_id' => $service->id])->assertAccepted();
        $this->assertSame('+963 944 123 456', $this->sentTo('/services/double-room/bookings')->data()['customer_phone']);

        $other = User::factory()->tourist()->create();
        $this->actingAs($other)->postJson(route('bookings.store'), $this->payload(['service_id' => $service->id]))->assertAccepted();
        $lastRequest = Http::recorded()->last()[0];
        $this->assertArrayNotHasKey('customer_phone', $lastRequest->data(), 'no phone, so the optional field is left out');
        $this->assertSame($other->email, $lastRequest->data()['customer_email']);
    }

    public function test_only_linked_visible_services_with_valid_dates_can_be_booked(): void
    {
        Http::fake();
        $unlinked = Category::factory()->create();
        $plain = Service::factory()->for(ServiceTemplate::factory()->for($unlinked), 'template')->create();

        $this->book(['service_id' => $plain->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['service_id' => 'هذه الخدمة لا تقبل الحجز عبر المنصة.']);

        $this->book(['service_id' => $this->bookableService(['is_visible' => false])->id])->assertJsonValidationErrors('service_id');

        $this->book(['service_id' => $this->bookableService()->id, 'start_date' => today()->subDay()->toDateString(), 'end_date' => today()->subDays(2)->toDateString(), 'persons' => 60])
            ->assertJsonValidationErrors(['start_date', 'end_date', 'persons']);

        Http::assertNothingSent();
        $this->assertSame(0, Booking::count());
    }

    public function test_a_plan_item_booking_must_match_the_tourists_item_and_not_be_booked_twice(): void
    {
        $this->providerAnswers();
        $service = $this->bookableService();
        $plan = Plan::factory()->for($this->tourist)->create();
        $item = PlanItem::factory()->for($plan)->create(['item_type' => 'service', 'place_id' => null, 'service_id' => $service->id]);
        $othersItem = PlanItem::factory()->create(['item_type' => 'service', 'place_id' => null, 'service_id' => $service->id]);

        $this->book(['service_id' => $service->id, 'plan_item_id' => $othersItem->id])
            ->assertJsonValidationErrors(['plan_item_id' => 'عنصر الخطة لا يطابق هذه الخدمة.']);

        $this->book(['service_id' => $service->id, 'plan_item_id' => $item->id])->assertAccepted()->assertJsonPath('data.plan_id', $plan->id);

        $this->book(['service_id' => $service->id, 'plan_item_id' => $item->id])
            ->assertJsonValidationErrors(['plan_item_id' => 'لهذا العنصر حجز قائم.']);
    }

    public function test_in_medical_plans_other_services_wait_for_the_confirmed_anchor_booking(): void
    {
        $this->providerAnswers();
        $hospital = $this->bookableService(['name' => 'جلسات العلاج']);
        $hotel = $this->bookableService();
        $plan = Plan::factory()->for($this->tourist)->create(['trip_type' => 'medical', 'anchor_service_id' => $hospital->id]);
        $item = PlanItem::factory()->for($plan)->create(['item_type' => 'stay', 'place_id' => null, 'service_id' => $hotel->id, 'end_day_no' => 2]);

        $this->book(['service_id' => $hotel->id, 'plan_item_id' => $item->id])
            ->assertJsonValidationErrors(['service_id' => 'احجز الخدمة الأساسية «جلسات العلاج» وانتظر تأكيدها قبل حجز بقية خدمات الخطة.']);

        $this->booking('pending', ['service' => $hospital]);
        $this->book(['service_id' => $hotel->id, 'plan_item_id' => $item->id])->assertJsonValidationErrors('service_id');

        $this->booking('confirmed', ['service' => $hospital]);
        $this->book(['service_id' => $hotel->id, 'plan_item_id' => $item->id])->assertAccepted();
    }

    public function test_cancelling_a_pending_booking_waits_for_the_provider(): void
    {
        $this->providerAnswers('cancelled');
        $booking = $this->booking('pending');

        $this->actingAs($this->tourist)->postJson(route('bookings.cancel', $booking))
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(['pending', 'cancel_requested', 'cancelled'], [$booking->statusHistory()->first()?->from_status, ...$booking->statusHistory()->pluck('to_status')->all()]);
        $this->assertNotNull($this->sentTo("/bookings/{$booking->external_reference}/cancel"));
        Notification::assertSentTo($booking->service->provider->user, BookingReceived::class, fn (BookingReceived $notification) => $notification->event === 'cancelled');
    }

    public function test_the_provider_is_told_when_a_cancellation_is_requested_in_app_and_by_email(): void
    {
        $this->providerAnswers('pending');
        $booking = $this->booking('confirmed', ['start_date' => today()->addDays(10), 'end_date' => today()->addDays(12)]);

        $this->actingAs($this->tourist)->postJson(route('bookings.cancel', $booking))->assertOk()->assertJsonPath('data.status', 'cancel_requested');

        $provider = $booking->service->provider->user;
        Notification::assertSentToTimes($provider, BookingReceived::class, 1);
        Notification::assertSentTo($provider, BookingReceived::class, fn (BookingReceived $notification, array $channels): bool => $notification->event === 'cancel_requested'
            && $channels === ['database', 'mail']
            && $notification->databaseType($provider) === 'booking.cancel_requested'
            && str_contains($notification->toArray($provider)['message'], 'طلب السائح إلغاء')
            && $notification->toMail($provider)->subject === 'طلب إلغاء حجز');
    }

    public function test_the_provider_is_not_told_of_a_cancellation_request_for_a_booking_still_being_sent(): void
    {
        Http::fake();
        $booking = $this->booking('sending');

        $this->actingAs($this->tourist)->postJson(route('bookings.cancel', $booking))->assertOk();

        Notification::assertNothingSentTo($booking->service->provider->user);
    }

    public function test_a_booking_still_being_sent_is_cancelled_without_calling_the_provider(): void
    {
        Http::fake();
        $booking = $this->booking('sending');

        $this->actingAs($this->tourist)->postJson(route('bookings.cancel', $booking))->assertOk()->assertJsonPath('data.status', 'cancelled');

        Http::assertNothingSent();
    }

    public function test_a_confirmed_booking_can_be_cancelled_until_seven_days_before_it_starts(): void
    {
        $this->providerAnswers('cancelled');
        $soon = $this->booking('confirmed', ['start_date' => today()->addDays(6), 'end_date' => today()->addDays(8)]);
        $later = $this->booking('confirmed', ['start_date' => today()->addDays(7), 'end_date' => today()->addDays(8)]);

        $this->actingAs($this->tourist)->postJson(route('bookings.cancel', $soon))
            ->assertForbidden()
            ->assertJsonPath('message', 'لا يمكن إلغاء حجز مؤكد قبل أقل من 7 أيام من بدايته.');
        $this->actingAs($this->tourist)->getJson(route('bookings.show', $soon))
            ->assertJsonPath('data.can_cancel', false);

        $this->actingAs($this->tourist)->postJson(route('bookings.cancel', $later))->assertOk()->assertJsonPath('data.status', 'cancelled');

        foreach (['rejected', 'cancelled', 'failed'] as $status) {
            $this->actingAs($this->tourist)->postJson(route('bookings.cancel', $this->booking($status)))->assertForbidden();
        }
    }

    public function test_a_booking_cannot_be_cancelled_here_when_the_provider_has_no_cancel_path(): void
    {
        Http::fake();
        $service = $this->bookableService();
        $service->provider->integration->update(['cancel_path' => null]);

        foreach (['sending', 'pending', 'confirmed'] as $status) {
            $booking = $this->booking($status, ['service' => $service, 'start_date' => today()->addDays(10), 'end_date' => today()->addDays(12)]);

            $this->actingAs($this->tourist)->getJson(route('bookings.show', $booking))
                ->assertJsonPath('data.can_cancel', false)
                ->assertJsonPath('data.cancel_blocked_reason', 'لا يقبل المزوّد الإلغاء عبر المنصة. تواصل معه مباشرة لإلغاء الحجز.');
            $this->actingAs($this->tourist)->postJson(route('bookings.cancel', $booking))->assertForbidden();

            $this->assertSame($status, $booking->fresh()->status);
        }

        Http::assertNothingSent();
    }

    public function test_tourists_reach_only_their_own_bookings(): void
    {
        $mine = $this->booking('pending');
        $others = Booking::factory()->withStatus('pending')->create(['service_id' => $mine->service_id]);

        $this->actingAs($this->tourist)->getJson(route('bookings.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonMissingPath('data.0.customer');

        $this->actingAs($this->tourist)->getJson(route('bookings.show', $others))->assertNotFound();
        $this->actingAs($this->tourist)->postJson(route('bookings.cancel', $others))->assertNotFound();
    }

    public function test_providers_see_bookings_of_their_own_services_only(): void
    {
        $mine = $this->booking('pending');
        $other = $this->booking('confirmed');
        $provider = $mine->service->provider->user;

        $this->actingAs($provider)->getJson(route('provider.bookings.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customer.email', 'sara@example.com')
            ->assertDontSee('secret-provider-token');

        $this->actingAs($provider)->getJson(route('provider.bookings.index', ['status' => 'confirmed']))->assertJsonCount(0, 'data');
        $this->actingAs($provider)->getJson(route('provider.bookings.show', $mine))->assertOk()->assertJsonPath('data.id', $mine->id);
        $this->actingAs($provider)->getJson(route('provider.bookings.show', $other))->assertNotFound();
        $this->actingAs($this->tourist)->getJson(route('provider.bookings.index'))->assertForbidden();
        $this->actingAs($provider)->postJson(route('bookings.store'), $this->payload(['service_id' => $mine->service_id]))->assertForbidden();
    }

    public function test_a_plan_item_with_an_active_booking_cannot_change(): void
    {
        $service = $this->bookableService();
        $plan = Plan::factory()->for($this->tourist)->create();
        $item = PlanItem::factory()->for($plan)->create(['item_type' => 'service', 'place_id' => null, 'service_id' => $service->id]);
        $booking = $this->booking('confirmed', ['service' => $service, 'plan_item_id' => $item->id]);

        $this->actingAs($this->tourist)->deleteJson(route('plan-items.destroy', $item))
            ->assertConflict()
            ->assertJsonPath('message', 'لهذا العنصر حجز قائم؛ ألغِ الحجز أولاً لتعديله أو حذفه.');
        $this->actingAs($this->tourist)
            ->putJson(route('plan-items.update', $item), ['item_type' => 'service', 'service_id' => $service->id, 'day_no' => 1, 'start_time' => '12:00', 'end_time' => '13:00'])
            ->assertConflict();

        $this->actingAs($this->tourist)->getJson(route('plans.show', $plan))
            ->assertJsonPath('data.items.0.booking.status', 'confirmed')
            ->assertJsonPath('data.items.0.service.bookable', true);

        $booking->update(['status' => 'cancelled']);
        $this->actingAs($this->tourist)->deleteJson(route('plan-items.destroy', $item))->assertOk();
    }

    public function test_a_plan_with_active_bookings_cannot_be_deleted(): void
    {
        $service = $this->bookableService();
        $plan = Plan::factory()->for($this->tourist)->create();
        $item = PlanItem::factory()->for($plan)->create(['item_type' => 'service', 'place_id' => null, 'service_id' => $service->id]);
        $this->booking('cancelled', ['service' => $service, 'plan_item_id' => $item->id, 'plan_id' => $plan->id]);
        $active = $this->booking('pending', ['service' => $service, 'plan_item_id' => $item->id, 'plan_id' => $plan->id]);

        $this->actingAs($this->tourist)->deleteJson(route('plans.destroy', $plan))
            ->assertConflict()
            ->assertJsonPath('message', 'لهذه الخطة حجوزات قائمة؛ ألغِ الحجوزات أولاً لحذف الخطة.');
        $this->assertModelExists($plan);

        $active->update(['status' => 'rejected']);
        $this->actingAs($this->tourist)->deleteJson(route('plans.destroy', $plan))->assertNoContent();
        $this->assertModelMissing($plan);
    }

    public function test_public_services_say_whether_they_can_be_booked(): void
    {
        $linked = $this->bookableService();

        $this->getJson(route('services.show', $linked))->assertOk()->assertJsonPath('data.bookable', true);
        $linked->bookingConfig()->delete();
        $this->getJson(route('services.show', $linked))->assertJsonPath('data.bookable', false);
    }
}
