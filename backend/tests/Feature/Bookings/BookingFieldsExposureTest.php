<?php

namespace Tests\Feature\Bookings;

use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingFieldsExposureTest extends TestCase
{
    use BookingTestHelpers;
    use RefreshDatabase;

    private const FIELDS = [
        ['key' => 'room_type', 'label' => 'نوع الغرفة', 'type' => 'select', 'required' => true, 'options' => ['single', 'double']],
    ];

    public function test_the_service_page_and_list_give_the_booking_fields_the_form_is_drawn_from(): void
    {
        $service = $this->bookableService();
        $service->bookingConfig->update(['booking_fields' => self::FIELDS]);
        $plain = $this->bookableService(['name' => 'جناح']);

        $this->getJson(route('services.show', $service))->assertOk()->assertJsonPath('data.booking_fields', self::FIELDS);
        $this->getJson(route('services.show', $plain))->assertOk()->assertJsonPath('data.booking_fields', []);

        $list = collect($this->getJson(route('services.index'))->assertOk()->json('data'))->keyBy('id');
        $this->assertSame(self::FIELDS, $list[$service->id]['booking_fields']);
    }

    public function test_a_plan_gives_the_booking_fields_of_its_services(): void
    {
        $service = $this->bookableService();
        $service->bookingConfig->update(['booking_fields' => self::FIELDS]);
        $tourist = User::factory()->tourist()->create();
        $plan = Plan::factory()->for($tourist)->create();
        PlanItem::factory()->for($plan)->create(['item_type' => 'service', 'place_id' => null, 'service_id' => $service->id]);

        $this->actingAs($tourist)->getJson(route('plans.show', $plan))
            ->assertOk()
            ->assertJsonPath('data.items.0.service.booking_fields', self::FIELDS);
    }
}
