<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\ProviderProfile;
use App\Models\TransportMode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlanManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $tourist;

    private TransportMode $taxi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tourist = User::factory()->tourist()->create();
        $this->taxi = TransportMode::create(['name' => 'تكسي', 'price_per_km' => 0.3]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'رحلة إلى دمشق',
            'trip_type' => 'tourism',
            'start_date' => today()->addWeek()->toDateString(),
            'duration_days' => 3,
            'travellers' => 2,
            'budget' => 300,
            'transport_mode_id' => $this->taxi->id,
            'start_latitude' => 33.5138,
            'start_longitude' => 36.2765,
            ...$overrides,
        ];
    }

    public function test_tourist_creates_a_plan(): void
    {
        $this->actingAs($this->tourist)
            ->postJson(route('plans.store'), $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.travellers', 2)
            ->assertJsonPath('data.transport_mode.name', 'تكسي')
            ->assertJsonPath('data.items', []);

        $this->assertSame($this->tourist->id, Plan::sole()->user_id);
    }

    public function test_travellers_default_to_one_in_the_database(): void
    {
        $id = DB::table('plans')->insertGetId([
            'user_id' => $this->tourist->id,
            'title' => 'رحلة',
            'trip_type' => 'tourism',
            'start_date' => today()->toDateString(),
            'duration_days' => 1,
        ]);

        $this->assertSame(1, Plan::findOrFail($id)->travellers);
    }

    public function test_plan_fields_are_validated(): void
    {
        $this->actingAs($this->tourist)
            ->postJson(route('plans.store'), $this->payload([
                'start_date' => today()->subDay()->toDateString(),
                'duration_days' => 31,
                'travellers' => 51,
                'start_latitude' => 30.0,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_date', 'duration_days', 'travellers', 'start_latitude']);
    }

    public function test_tourist_lists_and_reads_only_their_own_plans(): void
    {
        $own = Plan::factory()->for($this->tourist)->create();
        $other = Plan::factory()->create();

        $this->actingAs($this->tourist)->getJson(route('plans.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);

        $this->actingAs($this->tourist)->getJson(route('plans.show', $other))->assertNotFound();
        $this->actingAs($this->tourist)->putJson(route('plans.update', $other), $this->payload())->assertNotFound();
        $this->actingAs($this->tourist)->deleteJson(route('plans.destroy', $other))->assertNotFound();
    }

    public function test_plan_cannot_be_shortened_while_items_use_the_removed_days(): void
    {
        $plan = Plan::factory()->for($this->tourist)->create(['duration_days' => 5]);
        PlanItem::factory()->for($plan)->create(['day_no' => 4]);
        PlanItem::factory()->for($plan)->create(['day_no' => 2, 'end_day_no' => 5, 'item_type' => 'stay', 'place_id' => null]);

        $this->actingAs($this->tourist)
            ->putJson(route('plans.update', $plan), $this->payload(['duration_days' => 3, 'start_date' => $plan->start_date->toDateString()]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['duration_days' => 'انقل أو احذف عناصر الأيام 4، 5 قبل تقصير الخطة.']);

        $this->actingAs($this->tourist)
            ->putJson(route('plans.update', $plan), $this->payload(['duration_days' => 5, 'start_date' => $plan->start_date->toDateString(), 'title' => 'رحلة معدلة']))
            ->assertOk()
            ->assertJsonPath('data.title', 'رحلة معدلة');
    }

    public function test_tourist_deletes_a_plan_with_its_items(): void
    {
        $plan = Plan::factory()->for($this->tourist)->create();
        $item = PlanItem::factory()->for($plan)->create();

        $this->actingAs($this->tourist)->deleteJson(route('plans.destroy', $plan))->assertNoContent();

        $this->assertModelMissing($plan);
        $this->assertModelMissing($item);
    }

    public function test_only_tourists_have_plans(): void
    {
        $this->actingAs(ProviderProfile::factory()->create()->user)->getJson(route('plans.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->postJson(route('plans.store'), $this->payload())->assertForbidden();
    }

    public function test_guests_have_no_plans(): void
    {
        $this->getJson(route('plans.index'))->assertUnauthorized();
    }
}
