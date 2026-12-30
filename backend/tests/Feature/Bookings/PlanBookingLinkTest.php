<?php

namespace Tests\Feature\Bookings;

use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PlanBookingLinkTest extends TestCase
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

    private function book(array $changes)
    {
        return $this->actingAs($this->tourist)->postJson(route('bookings.store'), [
            'start_date' => today()->addDays(10)->toDateString(), 'end_date' => today()->addDays(12)->toDateString(), 'persons' => 2, ...$changes,
        ]);
    }

    private function medicalPlan($hospital): Plan
    {
        return Plan::factory()->for($this->tourist)->create(['trip_type' => 'medical', 'anchor_service_id' => $hospital->id]);
    }

    public function test_a_booking_for_a_plan_item_is_linked_to_the_plan(): void
    {
        $service = $this->bookableService();
        $plan = Plan::factory()->for($this->tourist)->create();
        $item = PlanItem::factory()->for($plan)->create(['item_type' => 'service', 'place_id' => null, 'service_id' => $service->id]);

        $this->book(['service_id' => $service->id, 'plan_item_id' => $item->id])->assertAccepted()->assertJsonPath('data.plan_id', $plan->id);

        $this->assertDatabaseHas('bookings', ['plan_item_id' => $item->id, 'plan_id' => $plan->id]);
    }

    public function test_the_chosen_entity_is_booked_for_its_plan(): void
    {
        $hospital = $this->bookableService(['name' => 'جلسات العلاج']);
        $plan = $this->medicalPlan($hospital);

        $this->book(['service_id' => $hospital->id, 'plan_id' => $plan->id])->assertAccepted()->assertJsonPath('data.plan_id', $plan->id);

        $this->book(['service_id' => $hospital->id, 'plan_id' => $plan->id])->assertJsonValidationErrors(['plan_id' => 'لهذه الخدمة حجز قائم في الخطة.']);
    }

    public function test_a_plan_booking_must_be_for_the_chosen_entity_of_the_tourists_own_plan(): void
    {
        $hospital = $this->bookableService(['name' => 'جلسات العلاج']);
        $other = $this->bookableService(['name' => 'مشفى آخر']);
        $plan = $this->medicalPlan($hospital);
        $strangers = Plan::factory()->create(['trip_type' => 'medical', 'anchor_service_id' => $hospital->id]);

        $this->book(['service_id' => $other->id, 'plan_id' => $plan->id])->assertJsonValidationErrors('plan_id');
        $this->book(['service_id' => $hospital->id, 'plan_id' => $strangers->id])->assertJsonValidationErrors('plan_id');
    }

    public function test_the_plan_says_whether_any_of_its_services_is_booked(): void
    {
        $hospital = $this->bookableService(['name' => 'جلسات العلاج']);
        $plan = $this->medicalPlan($hospital);
        $hasBooked = fn (): bool => $this->actingAs($this->tourist)->getJson(route('plans.show', $plan))->assertOk()->json('data.has_booked_service');

        $this->booking('confirmed', ['service' => $this->bookableService(), 'plan_id' => $this->medicalPlan($hospital)->id]);
        $this->assertFalse($hasBooked());

        $booking = $this->booking('pending', ['service' => $hospital, 'plan_id' => $plan->id]);
        $this->assertTrue($hasBooked());

        $booking->update(['status' => 'cancelled']);
        $this->assertFalse($hasBooked());
    }

    public function test_the_chosen_entity_booked_from_its_own_page_counts_for_the_plan(): void
    {
        $hospital = $this->bookableService(['name' => 'جلسات العلاج']);
        $plan = $this->medicalPlan($hospital);
        $booking = $this->booking('confirmed', ['service' => $hospital, 'start_date' => $plan->start_date, 'end_date' => $plan->start_date]);

        $this->assertTrue($plan->hasBookedService());

        $booking->update(['start_date' => $plan->start_date->subDays(5), 'end_date' => $plan->start_date->subDay()]);
        $this->assertFalse($plan->hasBookedService());
    }

    public function test_a_plan_with_an_active_chosen_entity_booking_cannot_be_deleted(): void
    {
        $hospital = $this->bookableService(['name' => 'جلسات العلاج']);
        $plan = $this->medicalPlan($hospital);
        $booking = $this->booking('pending', ['service' => $hospital, 'plan_id' => $plan->id]);

        $this->actingAs($this->tourist)->deleteJson(route('plans.destroy', $plan))
            ->assertConflict()
            ->assertJsonPath('message', 'لهذه الخطة حجوزات قائمة؛ ألغِ الحجوزات أولاً لحذف الخطة.');

        $booking->update(['status' => 'cancelled']);
        $this->actingAs($this->tourist)->deleteJson(route('plans.destroy', $plan))->assertNoContent();
    }

    public function test_the_chosen_entity_cannot_be_removed_while_its_booking_is_active(): void
    {
        $hospital = $this->bookableService(['name' => 'جلسات العلاج']);
        $plan = $this->medicalPlan($hospital);
        $booking = $this->booking('confirmed', ['service' => $hospital, 'plan_id' => $plan->id]);

        $this->actingAs($this->tourist)->deleteJson(route('plans.anchor.destroy', $plan))
            ->assertConflict()
            ->assertJsonPath('message', 'للخدمة الأساسية حجز قائم؛ ألغِ الحجز أولاً لتغييرها أو إزالتها.');

        $booking->update(['status' => 'cancelled']);
        $this->actingAs($this->tourist)->deleteJson(route('plans.anchor.destroy', $plan))->assertOk();
    }
}
