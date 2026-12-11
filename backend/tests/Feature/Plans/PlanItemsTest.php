<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\ProviderProfile;
use App\Models\PublicPlace;
use App\Models\Service;
use App\Models\ServiceTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PlanItemsTest extends TestCase
{
    use RefreshDatabase;

    private User $tourist;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tourist = User::factory()->tourist()->create();
        $this->plan = Plan::factory()->for($this->tourist)->create(['duration_days' => 3]);
    }

    private function add(array $item): TestResponse
    {
        return $this->actingAs($this->tourist)->postJson(route('plans.items.store', $this->plan), $item);
    }

    private function visibleService(): Service
    {
        $provider = ProviderProfile::factory()->create();

        return Service::factory()->for(ServiceTemplate::factory()->for($provider->mainCategory), 'template')->for($provider, 'provider')->create();
    }

    public function test_tourist_adds_places_services_stays_and_free_time(): void
    {
        $place = PublicPlace::factory()->create(['name' => 'قلعة دمشق']);
        $hotel = $this->visibleService();
        $restaurant = $this->visibleService();

        $this->add(['item_type' => 'stay', 'service_id' => $hotel->id, 'day_no' => 1, 'end_day_no' => 3, 'start_time' => '14:00', 'end_time' => '12:00'])->assertOk();
        $this->add(['item_type' => 'place', 'place_id' => $place->id, 'day_no' => 1, 'start_time' => '16:00', 'end_time' => '17:30'])->assertOk();
        $this->add(['item_type' => 'service', 'service_id' => $restaurant->id, 'day_no' => 1, 'start_time' => '19:00', 'end_time' => '20:30'])->assertOk();
        $this->add(['item_type' => 'free_time', 'day_no' => 2, 'start_time' => '10:00', 'end_time' => '12:00'])
            ->assertOk()
            ->assertJsonCount(4, 'data.items')
            ->assertJsonPath('data.items.1.place.name', 'قلعة دمشق')
            ->assertJsonPath('data.items.2.service.provider_name', $restaurant->provider->business_name);
    }

    public function test_plan_items_include_the_coordinates_of_places_and_services(): void
    {
        $place = PublicPlace::factory()->create(['latitude' => 33.5116670, 'longitude' => 36.3019440]);
        $service = $this->visibleService();
        $service->update(['latitude' => 33.5200000, 'longitude' => 36.3100000]);
        $unlocated = $this->visibleService();
        $unlocated->update(['latitude' => null, 'longitude' => null]);

        $this->add(['item_type' => 'place', 'place_id' => $place->id, 'day_no' => 1, 'start_time' => '09:00', 'end_time' => '10:00'])->assertOk();
        $this->add(['item_type' => 'service', 'service_id' => $service->id, 'day_no' => 1, 'start_time' => '11:00', 'end_time' => '12:00'])->assertOk();
        $this->add(['item_type' => 'service', 'service_id' => $unlocated->id, 'day_no' => 1, 'start_time' => '13:00', 'end_time' => '14:00'])
            ->assertOk()
            ->assertJsonPath('data.items.0.place.latitude', '33.5116670')
            ->assertJsonPath('data.items.0.place.longitude', '36.3019440')
            ->assertJsonPath('data.items.1.service.latitude', '33.5200000')
            ->assertJsonPath('data.items.1.service.longitude', '36.3100000')
            ->assertJsonPath('data.items.2.service.latitude', null)
            ->assertJsonPath('data.items.2.service.longitude', null);
    }

    public function test_items_must_fit_the_trip_days_and_a_stay_must_last_a_night(): void
    {
        $place = PublicPlace::factory()->create();

        $this->add(['item_type' => 'place', 'place_id' => $place->id, 'day_no' => 4, 'start_time' => '10:00', 'end_time' => '11:00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('day_no');

        $this->add(['item_type' => 'stay', 'service_id' => $this->visibleService()->id, 'day_no' => 2, 'end_day_no' => 2, 'start_time' => '14:00', 'end_time' => '12:00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_day_no');
    }

    public function test_only_active_places_and_publicly_visible_services_can_be_added(): void
    {
        $inactive = PublicPlace::factory()->create(['is_active' => false]);
        $hidden = $this->visibleService();
        $hidden->update(['is_visible' => false]);
        $pendingProvider = ProviderProfile::factory()->pending()->create();
        $pendingService = Service::factory()->for(ServiceTemplate::factory()->for($pendingProvider->mainCategory), 'template')->for($pendingProvider, 'provider')->create();

        $this->add(['item_type' => 'place', 'place_id' => $inactive->id, 'day_no' => 1, 'start_time' => '10:00', 'end_time' => '11:00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('place_id');

        foreach ([$hidden, $pendingService] as $service) {
            $this->add(['item_type' => 'service', 'service_id' => $service->id, 'day_no' => 1, 'start_time' => '10:00', 'end_time' => '11:00'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['service_id' => 'الخدمة المختارة غير متاحة.']);
        }
    }

    public function test_times_must_be_in_order_and_may_not_overlap_on_the_same_day(): void
    {
        $place = PublicPlace::factory()->create();
        PlanItem::factory()->for($this->plan)->create(['day_no' => 1, 'start_time' => '10:00', 'end_time' => '12:00']);

        $this->add(['item_type' => 'place', 'place_id' => $place->id, 'day_no' => 1, 'start_time' => '13:00', 'end_time' => '12:30'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_time');

        $this->add(['item_type' => 'free_time', 'day_no' => 1, 'start_time' => '11:30', 'end_time' => '13:00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_time' => 'يتداخل هذا الوقت مع عنصر آخر في اليوم نفسه.']);

        $this->add(['item_type' => 'free_time', 'day_no' => 1, 'start_time' => '12:00', 'end_time' => '13:00'])->assertOk();
        $this->add(['item_type' => 'free_time', 'day_no' => 2, 'start_time' => '11:00', 'end_time' => '12:00'])->assertOk();
    }

    public function test_tourist_moves_an_item_and_it_does_not_overlap_itself(): void
    {
        $item = PlanItem::factory()->for($this->plan)->create(['day_no' => 1, 'start_time' => '10:00', 'end_time' => '12:00']);

        $this->actingAs($this->tourist)
            ->putJson(route('plan-items.update', $item), ['item_type' => 'place', 'place_id' => $item->place_id, 'day_no' => 2, 'start_time' => '11:00', 'end_time' => '12:00'])
            ->assertOk()
            ->assertJsonPath('data.items.0.day_no', 2);
    }

    public function test_tourist_removes_an_item(): void
    {
        $item = PlanItem::factory()->for($this->plan)->create();

        $this->actingAs($this->tourist)->deleteJson(route('plan-items.destroy', $item))->assertOk()->assertJsonPath('data.items', []);

        $this->assertModelMissing($item);
    }

    public function test_items_of_other_tourists_plans_are_not_reachable(): void
    {
        $otherItem = PlanItem::factory()->create();
        $otherPlan = $otherItem->plan;

        $this->actingAs($this->tourist)
            ->postJson(route('plans.items.store', $otherPlan), ['item_type' => 'free_time', 'day_no' => 1, 'start_time' => '10:00', 'end_time' => '11:00'])
            ->assertNotFound();
        $this->actingAs($this->tourist)->deleteJson(route('plan-items.destroy', $otherItem))->assertNotFound();

        $this->assertModelExists($otherItem);
    }
}
