<?php

namespace Tests\Feature\Bookings;

use App\Jobs\SendBookingToProvider;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\Service;
use App\Models\ServiceTemplate;
use App\Models\User;
use App\Services\Booking\BookingService;
use App\Services\Booking\ProviderAnswer;
use App\Services\Booking\ProviderCallFailed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class BookingFromServiceTest extends TestCase
{
    use BookingTestHelpers;
    use RefreshDatabase;

    private User $tourist;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->tourist = $this->tourist();
        $this->providerAnswers();
    }

    private function book(Service $service, array $changes = [])
    {
        return $this->actingAs($this->tourist)->postJson(route('bookings.store'), [
            'service_id' => $service->id,
            'create_plan' => true,
            'start_date' => today()->addDays(10)->toDateString(),
            'end_date' => today()->addDays(12)->toDateString(),
            'persons' => 2,
            ...$changes,
        ]);
    }

    private function anchorService(string $tripType): Service
    {
        $category = Category::factory()->create();
        $category->tripTypes()->create(['trip_type' => $tripType, 'is_anchor' => true]);

        return $this->bookableService(['name' => 'جلسات العلاج', 'pricing_unit' => 'per_session', 'latitude' => 33.512, 'longitude' => 36.305, 'template_id' => ServiceTemplate::factory()->for($category)->create()->id]);
    }

    public function test_booking_a_lodging_creates_a_plan_with_one_stay_and_links_the_booking(): void
    {
        $room = $this->bookableService();

        $id = $this->book($room)->assertAccepted()->json('data.id');

        $plan = Plan::query()->sole();
        $booking = Booking::query()->findOrFail($id);
        $this->assertTrue($plan->created_by_booking);
        $this->assertSame('حجز: غرفة مزدوجة', $plan->title);
        $this->assertSame('tourism', $plan->trip_type);
        $this->assertSame(today()->addDays(10)->toDateString(), $plan->start_date->toDateString());
        $this->assertSame(3, $plan->duration_days);
        $this->assertSame(2, $plan->travellers);
        $this->assertSame($plan->id, $booking->plan_id);
        $stay = PlanItem::query()->sole();
        $this->assertSame([$plan->id, 'stay', 1, 3, $booking->plan_item_id], [$stay->plan_id, $stay->item_type, $stay->day_no, $stay->end_day_no, $stay->id]);
        $this->assertNotNull($this->sentTo('double-room'));
    }

    public function test_a_service_that_is_not_a_stay_becomes_a_visit_on_the_first_day(): void
    {
        $tour = $this->bookableService(['pricing_unit' => 'per_person']);

        $this->book($tour)->assertAccepted();

        $item = PlanItem::query()->sole();
        $this->assertSame(['service', 1, null], [$item->item_type, $item->day_no, $item->end_day_no]);
    }

    public function test_a_medical_provider_becomes_the_chosen_entity_of_a_medical_plan(): void
    {
        $hospital = $this->anchorService('medical');

        $id = $this->book($hospital)->assertAccepted()->json('data.id');

        $plan = Plan::query()->sole();
        $this->assertSame(['medical', $hospital->id, 0], [$plan->trip_type, $plan->anchor_service_id, $plan->items()->count()]);
        $this->assertSame($plan->id, Booking::query()->findOrFail($id)->plan_id);
    }

    public function test_the_plan_is_marked_in_the_plans_list(): void
    {
        $this->book($this->bookableService())->assertAccepted();
        Plan::factory()->for($this->tourist)->create(['title' => 'رحلتي']);

        $titles = $this->actingAs($this->tourist)->getJson(route('plans.index'))->assertOk()->json('data');

        $this->assertEqualsCanonicalizing([['رحلتي', false], ['حجز: غرفة مزدوجة', true]], collect($titles)->map(fn (array $plan) => [$plan['title'], $plan['created_by_booking']])->all());
    }

    public function test_the_request_cannot_name_a_plan_and_ask_for_a_new_one(): void
    {
        $room = $this->bookableService();
        $plan = Plan::factory()->for($this->tourist)->create();

        $this->book($room, ['plan_id' => $plan->id])->assertJsonValidationErrors('create_plan');
        $this->book($room, ['end_date' => today()->addDays(10 + 30)->toDateString()])->assertJsonValidationErrors('end_date');
        $this->assertSame(1, Plan::query()->count());
    }

    public function test_the_plan_and_the_booking_are_created_together_or_not_at_all(): void
    {
        $room = $this->bookableService();
        $this->mock(BookingService::class)->shouldReceive('create')->andThrow(new RuntimeException('database down'));

        $this->book($room)->assertServerError();

        $this->assertSame(0, Plan::query()->count());
        $this->assertSame(0, PlanItem::query()->count());
        $this->assertSame(0, Booking::query()->count());
    }

    public function test_a_failed_send_removes_the_plan_that_holds_only_that_booking(): void
    {
        $room = $this->bookableService();
        $id = $this->book($room)->assertAccepted()->json('data.id');
        $booking = Booking::query()->findOrFail($id);

        $booking->update(['status' => 'sending']);
        (new SendBookingToProvider($booking))->failed(new ProviderCallFailed('Could not reach the provider.'));

        $this->assertSame('failed', $booking->fresh()->status);
        $this->assertSame(0, Plan::query()->count());
        $this->assertNull($booking->fresh()->plan_id);
    }

    public function test_a_rejection_or_a_cancellation_removes_an_empty_plan(): void
    {
        $this->providerAnswers('rejected');
        $first = $this->book($this->bookableService())->assertAccepted()->json('data.id');
        $this->assertSame('rejected', Booking::query()->findOrFail($first)->status);
        $this->assertSame(0, Plan::query()->count());

        $this->providerAnswers('pending');
        $second = $this->book($this->bookableService())->assertAccepted()->json('data.id');
        $this->assertSame(1, Plan::query()->count());
        $this->actingAs($this->tourist)->postJson(route('bookings.cancel', $second))->assertOk();
        $booking = Booking::query()->findOrFail($second);
        app(BookingService::class)->apply($booking, new ProviderAnswer('VBP-123', 'cancelled', []), 'provider_poll');

        $this->assertSame(0, Plan::query()->count());
    }

    public function test_a_plan_the_tourist_added_to_is_kept_with_the_booking_status(): void
    {
        $room = $this->bookableService();
        $id = $this->book($room)->assertAccepted()->json('data.id');
        $plan = Plan::query()->sole();
        PlanItem::factory()->for($plan)->create(['item_type' => 'free_time', 'place_id' => null, 'service_id' => null, 'day_no' => 2]);

        $booking = Booking::query()->findOrFail($id);
        app(BookingService::class)->apply($booking, new ProviderAnswer('VBP-123', 'rejected', []), 'provider_poll');

        $this->assertModelExists($plan);
        $this->assertSame('rejected', $booking->fresh()->status);
        $this->assertSame($plan->id, $booking->fresh()->plan_id);
    }

    public function test_a_plan_made_by_the_tourist_is_never_removed_with_its_booking(): void
    {
        $room = $this->bookableService();
        $plan = Plan::factory()->for($this->tourist)->create();
        $item = PlanItem::factory()->for($plan)->create(['item_type' => 'service', 'place_id' => null, 'service_id' => $room->id]);
        $booking = $this->booking('pending', ['service' => $room, 'plan_item_id' => $item->id, 'plan_id' => $plan->id]);

        app(BookingService::class)->apply($booking, new ProviderAnswer('VBP-1', 'rejected', []), 'provider_poll');

        $this->assertModelExists($plan);
    }
}
