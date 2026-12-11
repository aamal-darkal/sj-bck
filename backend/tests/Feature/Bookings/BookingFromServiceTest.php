<?php

namespace Tests\Feature\Bookings;

use App\Models\Booking;
use App\Models\Plan;
use App\Models\User;
use App\Services\Booking\BookingService;
use App\Services\Booking\ProviderAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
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

    public function test_a_booking_made_from_a_service_page_stands_on_its_own(): void
    {
        $id = $this->bookRoom();

        $booking = Booking::query()->findOrFail($id);
        $this->assertNull($booking->plan_id);
        $this->assertNull($booking->plan_item_id);
        $this->assertSame(0, Plan::query()->count());
        $this->assertNotNull($this->sentTo('double-room'));
    }

    public function test_cancelling_it_leaves_the_tourists_plans_alone(): void
    {
        $plan = Plan::factory()->for($this->tourist)->create();
        $this->providerAnswers('pending');
        $id = $this->bookRoom();

        $this->actingAs($this->tourist)->postJson(route('bookings.cancel', $id))->assertOk();
        app(BookingService::class)->apply(Booking::query()->findOrFail($id), new ProviderAnswer('VBP-123', 'cancelled', []), 'provider_poll');

        $this->assertSame('cancelled', Booking::query()->findOrFail($id)->status);
        $this->assertModelExists($plan);
    }

    private function bookRoom(): int
    {
        return $this->actingAs($this->tourist)->postJson(route('bookings.store'), [
            'service_id' => $this->bookableService()->id,
            'start_date' => today()->addDays(10)->toDateString(),
            'end_date' => today()->addDays(12)->toDateString(),
            'persons' => 2,
        ])->assertAccepted()->json('data.id');
    }
}
