<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\ProviderProfile;
use App\Models\PublicPlace;
use App\Models\Service;
use App\Models\ServiceTemplate;
use App\Models\TransportMode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CostCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private User $tourist;

    private TransportMode $taxi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tourist = User::factory()->tourist()->create();
        $this->taxi = TransportMode::create(['name' => 'تكسي', 'price_per_km' => 0.30, 'capacity' => 4]);
    }

    /**
     * OSRM answers every leg with 2 km / 6 minutes.
     */
    private function osrmTwoKmPerLeg(): void
    {
        config(['services.osrm.url' => 'https://osrm.test']);
        Http::fake(function ($request) {
            $stops = count(explode(';', explode('/route/v1/driving/', parse_url($request->url(), PHP_URL_PATH))[1]));

            return Http::response(['code' => 'Ok', 'routes' => [['legs' => array_fill(0, $stops - 1, ['distance' => 2000, 'duration' => 360])]]]);
        });
    }

    private function plan(array $attributes = []): Plan
    {
        return Plan::factory()->for($this->tourist)->create([
            'start_date' => '2027-01-02',
            'duration_days' => 3,
            'travellers' => 2,
            'transport_mode_id' => $this->taxi->id,
            'start_latitude' => 33.5138,
            'start_longitude' => 36.2765,
            ...$attributes,
        ]);
    }

    private function service(string $unit, float $price, ?array $location = [33.512, 36.305]): Service
    {
        $provider = ProviderProfile::factory()->create();

        return Service::factory()
            ->for(ServiceTemplate::factory()->for($provider->mainCategory), 'template')
            ->for($provider, 'provider')
            ->create(['pricing_unit' => $unit, 'price' => $price, 'latitude' => $location[0] ?? null, 'longitude' => $location[1] ?? null]);
    }

    private function place(array $attributes = []): PublicPlace
    {
        return PublicPlace::factory()->create(['entry_price' => 3, 'is_always_open' => true, ...$attributes]);
    }

    private function cost(Plan $plan): array
    {
        return $this->actingAs($this->tourist)->getJson(route('plans.show', $plan))->assertOk()->json('data.cost');
    }

    public function test_items_are_priced_by_travellers_pricing_unit_and_nights(): void
    {
        $this->osrmTwoKmPerLeg();
        $plan = $this->plan(['transport_mode_id' => null, 'start_latitude' => null, 'start_longitude' => null]);
        PlanItem::factory()->for($plan)->create(['place_id' => $this->place()->id, 'day_no' => 1]);
        PlanItem::factory()->for($plan)->create(['item_type' => 'service', 'place_id' => null, 'service_id' => $this->service('per_person', 10)->id, 'day_no' => 1, 'start_time' => '13:00', 'end_time' => '14:00']);
        PlanItem::factory()->for($plan)->create(['item_type' => 'stay', 'place_id' => null, 'service_id' => $this->service('per_night', 50)->id, 'day_no' => 1, 'end_day_no' => 3, 'start_time' => '14:00', 'end_time' => '12:00']);
        PlanItem::factory()->for($plan)->create(['item_type' => 'service', 'place_id' => null, 'service_id' => $this->service('fixed', 25)->id, 'day_no' => 2, 'start_time' => '09:00', 'end_time' => '10:00']);

        $cost = $this->cost($plan);

        $this->assertEquals(3 * 2 + 10 * 2 + 50 * 2 + 25, $cost['items_cost']);
        $this->assertSame(['6.00', '20.00', '100.00', '25.00'], $plan->items()->get()->sortBy('id')->pluck('item_cost')->values()->all());
    }

    public function test_transport_runs_from_the_start_through_the_stops_and_back_with_a_ten_percent_range(): void
    {
        $this->osrmTwoKmPerLeg();
        $plan = $this->plan(['duration_days' => 1]);
        $first = PlanItem::factory()->for($plan)->create(['place_id' => $this->place()->id, 'start_time' => '10:00', 'end_time' => '11:00']);
        PlanItem::factory()->for($plan)->create(['place_id' => $this->place()->id, 'start_time' => '12:00', 'end_time' => '13:00']);

        $cost = $this->cost($plan);

        $this->assertEquals(6.0, $cost['transport_km'], 'start → A → B → start, 2 km each');
        $this->assertEquals(1.8, $cost['transport_cost']);
        $this->assertEqualsWithDelta(13.62, $cost['cost_min'], 0.001);
        $this->assertEqualsWithDelta(13.98, $cost['cost_max'], 0.001);
        $this->assertCount(3, $cost['days'][0]['legs']);
        $this->assertSame($first->id, $cost['days'][0]['legs'][0]['to_item_id']);
        $this->assertNull($cost['days'][0]['legs'][2]['to_item_id'], 'the return leg');
        $this->assertSame('2.00', $first->fresh()->distance_km_from_prev);
        $this->assertSame('0.60', $first->fresh()->transport_cost);
        $this->assertSame(['13.62', '13.98'], [$plan->fresh()->cost_min, $plan->fresh()->cost_max]);
    }

    public function test_transport_is_paid_for_every_started_vehicle(): void
    {
        $this->osrmTwoKmPerLeg();

        foreach ([[1, 1], [4, 1], [5, 2], [8, 2], [9, 3]] as [$travellers, $vehicles]) {
            $plan = $this->plan(['duration_days' => 1, 'travellers' => $travellers]);
            $first = PlanItem::factory()->for($plan)->create(['place_id' => $this->place()->id, 'start_time' => '10:00', 'end_time' => '11:00']);

            $cost = $this->cost($plan);

            $this->assertSame($vehicles, $cost['vehicles'], "{$travellers} travellers");
            $this->assertEquals(round(4 * 0.30 * $vehicles, 2), $cost['transport_cost']);
            $this->assertEquals(round(0.60 * $vehicles, 2), $cost['days'][0]['legs'][0]['cost']);
            $this->assertEquals(round(0.60 * $vehicles, 2), (float) $first->fresh()->transport_cost);
            $this->assertSame($vehicles > 1, in_array('multiple_vehicles', array_column($cost['warnings'], 'code'), true));
        }
    }

    public function test_changing_the_capacity_of_the_mode_recalculates_the_plan(): void
    {
        $this->osrmTwoKmPerLeg();
        $plan = $this->plan(['duration_days' => 1, 'travellers' => 6]);
        PlanItem::factory()->for($plan)->create(['place_id' => $this->place()->id, 'start_time' => '10:00', 'end_time' => '11:00']);
        $this->assertSame(2, $this->cost($plan)['vehicles']);

        $this->travel(1)->minutes();
        $this->taxi->update(['capacity' => 6]);

        $cost = $this->cost($plan);
        $this->assertSame(1, $cost['vehicles']);
        $this->assertEquals(1.2, $cost['transport_cost']);
    }

    public function test_a_plan_without_a_transport_mode_has_no_vehicles(): void
    {
        $plan = $this->plan(['transport_mode_id' => null, 'travellers' => 9]);

        $cost = $this->cost($plan);

        $this->assertNull($cost['vehicles']);
        $this->assertNotContains('multiple_vehicles', array_column($cost['warnings'], 'code'));
    }

    public function test_days_after_check_in_start_and_end_at_the_accommodation(): void
    {
        $this->osrmTwoKmPerLeg();
        $plan = $this->plan(['duration_days' => 3]);
        PlanItem::factory()->for($plan)->create(['item_type' => 'stay', 'place_id' => null, 'service_id' => $this->service('per_night', 50, [33.515, 36.300])->id, 'day_no' => 1, 'end_day_no' => 3, 'start_time' => '14:00', 'end_time' => '12:00']);
        PlanItem::factory()->for($plan)->create(['place_id' => $this->place()->id, 'day_no' => 2]);

        $days = $this->cost($plan)['days'];

        $this->assertCount(0, $days[0]['legs'], 'no stops on day 1');
        $this->assertCount(2, $days[1]['legs'], 'hotel → place → hotel');
        Http::assertSent(fn ($request) => str_contains($request->url(), '36.3,33.515;'));
    }

    public function test_warnings_explain_what_the_estimate_cannot_guarantee(): void
    {
        $plan = $this->plan(['duration_days' => 1, 'budget' => 5, 'transport_mode_id' => null]);
        $museum = $this->place(['name' => 'متحف', 'entry_price' => null, 'is_always_open' => false]);
        $museum->workingHours()->create(['day_of_week' => 0, 'opens_at' => '09:00', 'closes_at' => '14:00']);
        PlanItem::factory()->for($plan)->create(['place_id' => $museum->id, 'start_time' => '13:00', 'end_time' => '15:00']);
        PlanItem::factory()->for($plan)->create(['place_id' => $this->place(['entry_price' => 10])->id, 'start_time' => '16:00', 'end_time' => '17:00']);

        $codes = collect($this->cost($plan)['warnings'])->pluck('code')->all();

        $this->assertEqualsCanonicalizing(['outside_opening_hours', 'unknown_prices', 'no_transport_mode', 'approximate_distance', 'over_budget'], $codes);
    }

    public function test_a_visit_within_opening_hours_has_no_warning(): void
    {
        $this->osrmTwoKmPerLeg();
        $plan = $this->plan(['duration_days' => 1]);
        $museum = $this->place(['is_always_open' => false]);
        $museum->workingHours()->create(['day_of_week' => 0, 'opens_at' => '09:00', 'closes_at' => '17:00']);
        PlanItem::factory()->for($plan)->create(['place_id' => $museum->id, 'start_time' => '10:00', 'end_time' => '12:00']);

        $this->assertSame([], $this->cost($plan)['warnings'], '2027-01-02 is a Saturday (day 0)');
    }

    public function test_adding_an_item_returns_the_new_cost(): void
    {
        $this->osrmTwoKmPerLeg();
        $plan = $this->plan(['duration_days' => 1]);

        $this->actingAs($this->tourist)
            ->postJson(route('plans.items.store', $plan), ['item_type' => 'place', 'place_id' => $this->place()->id, 'day_no' => 1, 'start_time' => '10:00', 'end_time' => '11:00'])
            ->assertOk()
            ->assertJsonPath('data.cost.items_cost', 6)
            ->assertJsonPath('data.cost.transport_km', 4)
            ->assertJsonPath('data.items.0.distance_km_from_prev', '2.00');
    }

    public function test_reading_a_plan_returns_the_stored_cost_without_recalculating(): void
    {
        $this->osrmTwoKmPerLeg();
        $plan = $this->plan(['duration_days' => 1]);
        PlanItem::factory()->for($plan)->create(['item_type' => 'place', 'place_id' => $this->place()->id, 'day_no' => 1, 'start_time' => '10:00', 'end_time' => '11:00']);

        $this->cost($plan);
        $calculatedAt = $plan->fresh()->cost_calculated_at;
        $this->travel(1)->hours();

        $this->assertSame(6, $this->cost($plan)['items_cost']);
        $this->assertEquals($calculatedAt, $plan->fresh()->cost_calculated_at);
        Http::assertSentCount(1);
    }

    public function test_reading_a_plan_recalculates_after_a_price_in_it_changed(): void
    {
        $this->osrmTwoKmPerLeg();
        $place = $this->place();
        $hotel = $this->service('per_night', 40);
        $plan = $this->plan(['duration_days' => 2]);
        PlanItem::factory()->for($plan)->create(['item_type' => 'place', 'place_id' => $place->id, 'day_no' => 1, 'start_time' => '10:00', 'end_time' => '11:00']);
        PlanItem::factory()->for($plan)->create(['item_type' => 'stay', 'service_id' => $hotel->id, 'day_no' => 1, 'end_day_no' => 2, 'start_time' => '14:00', 'end_time' => '15:00']);
        $this->assertSame(46, $this->cost($plan)['items_cost']);

        $this->travel(1)->minutes();
        $place->update(['entry_price' => 10]);
        $this->assertSame(60, $this->cost($plan)['items_cost']);

        $this->travel(1)->minutes();
        $hotel->update(['price' => 50]);
        $this->assertSame(70, $this->cost($plan)['items_cost']);

        $this->travel(1)->minutes();
        $this->taxi->update(['price_per_km' => 0.5]);
        $this->assertEquals(round(70 + $this->cost($plan)['transport_km'] * 0.5 * 1.1, 2), $this->cost($plan)['cost_max']);

        $this->travel(1)->minutes();
        PublicPlace::factory()->create();
        $calculatedAt = $plan->fresh()->cost_calculated_at;
        $this->cost($plan);
        $this->assertEquals($calculatedAt, $plan->fresh()->cost_calculated_at, 'unrelated places do not trigger a recalculation');
    }

    public function test_approximate_legs_are_retried_once_they_are_due(): void
    {
        config(['services.osrm.url' => 'https://osrm.test']);
        $this->freezeTime();
        $osrmIsUp = false;
        $requests = 0;
        Http::fake(function ($request) use (&$osrmIsUp, &$requests) {
            $requests++;

            return $osrmIsUp
                ? Http::response(['code' => 'Ok', 'routes' => [['legs' => array_fill(0, 2, ['distance' => 2000, 'duration' => 360])]]])
                : Http::response([], 503);
        });
        $plan = $this->plan(['duration_days' => 1]);
        PlanItem::factory()->for($plan)->create(['item_type' => 'place', 'place_id' => $this->place()->id, 'day_no' => 1, 'start_time' => '10:00', 'end_time' => '11:00']);

        $this->assertTrue($this->cost($plan)['days'][0]['legs'][0]['approximate']);
        $requestsWhileDown = $requests;
        $osrmIsUp = true;

        $this->travel(30)->seconds();
        $this->assertTrue($this->cost($plan)['days'][0]['legs'][0]['approximate'], 'not due yet');
        $this->assertSame($requestsWhileDown, $requests);

        $this->travel(31)->seconds();
        $cost = $this->cost($plan);
        $this->assertFalse($cost['days'][0]['legs'][0]['approximate']);
        $this->assertSame(4.0, (float) $cost['transport_km']);
        $this->assertNotContains('approximate_distance', array_column($cost['warnings'], 'code'));
    }
}
