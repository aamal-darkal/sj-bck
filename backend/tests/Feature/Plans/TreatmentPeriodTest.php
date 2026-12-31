<?php

namespace Tests\Feature\Plans;

use App\Models\Category;
use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\PublicPlace;
use App\Models\Service;
use App\Models\ServiceTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TreatmentPeriodTest extends TestCase
{
    use RefreshDatabase;

    private Service $clinic;

    private Plan $plan;

    /**
     * A six-day trip whose treatment starts on day 2: complete rest on day 2, calm on days 3 and 4, free from day 5.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['*' => Http::response([], 500)]);

        $category = Category::factory()->create();
        $category->tripTypes()->create(['trip_type' => 'medical', 'is_anchor' => true]);
        $this->clinic = Service::factory()
            ->for(ServiceTemplate::factory()->for($category), 'template')
            ->create(['name' => 'تصحيح بصر', 'price' => 50, 'pricing_unit' => 'per_day']);
        $this->clinic->replaceTreatmentPhases([['days' => 1, 'max_activity' => null], ['days' => 2, 'max_activity' => 'calm']]);

        $this->plan = Plan::factory()->for(User::factory()->tourist())->create([
            'trip_type' => 'medical',
            'start_date' => '2027-01-02',
            'duration_days' => 6,
            'anchor_service_id' => $this->clinic->id,
            'treatment_day' => 2,
            'budget' => null,
        ]);
    }

    private function visit(int $day, ?string $level, string $name): PlanItem
    {
        return PlanItem::factory()
            ->for($this->plan)
            ->for(PublicPlace::factory()->create(['name' => $name, 'activity_level' => $level, 'entry_price' => 0]), 'place')
            ->create(['day_no' => $day]);
    }

    /**
     * @return array<string, mixed>
     */
    private function cost(): array
    {
        return $this->actingAs($this->plan->user)->getJson(route('plans.show', $this->plan))->assertOk()->json('data.cost');
    }

    /**
     * @return array<int, array{code: string, message: string}>
     */
    private function warnings(string $code): array
    {
        return array_values(array_filter($this->cost()['warnings'], fn (array $warning): bool => $warning['code'] === $code));
    }

    public function test_only_activities_above_the_level_of_their_day_are_flagged(): void
    {
        $this->visit(1, 'active', 'قبل العلاج');
        $rest = $this->visit(2, 'calm', 'متحف هادئ');
        $this->visit(3, 'calm', 'حديقة هادئة');
        $this->visit(3, null, 'مكان بلا مستوى');
        $climb = $this->visit(4, 'active', 'قلعة عالية');
        $this->visit(5, 'active', 'بعد العلاج');

        $warnings = $this->warnings('activity_not_allowed');

        $this->assertSame([$rest->id, $climb->id], array_column($warnings, 'item_id'));
        $this->assertSame('«متحف هادئ» في اليوم 2، وهو يوم راحة تامة بحسب فترة العلاج. ننصحك بنقله إلى يوم آخر.', $warnings[0]['message']);
        $this->assertSame('نشاط «قلعة عالية» حركي، وأعلى نشاط مسموح في اليوم 4 بحسب فترة العلاج هو هادئ. ننصحك بنقله إلى يوم آخر.', $warnings[1]['message']);
    }

    public function test_an_activity_is_advised_against_but_still_added(): void
    {
        $place = PublicPlace::factory()->create(['activity_level' => 'active']);

        $this->actingAs($this->plan->user)
            ->postJson(route('plans.items.store', $this->plan), ['item_type' => 'place', 'place_id' => $place->id, 'day_no' => 3, 'start_time' => '10:00', 'end_time' => '11:00'])
            ->assertSuccessful();

        $this->assertCount(1, $this->warnings('activity_not_allowed'));
    }

    public function test_a_stay_is_flagged_only_when_its_nights_include_a_rest_day(): void
    {
        $hotel = Service::factory()->create(['name' => 'غرفة مفردة']);
        $stay = fn (int $from, int $to) => PlanItem::factory()->for($this->plan)->create(['item_type' => 'stay', 'place_id' => null, 'service_id' => $hotel->id, 'day_no' => $from, 'end_day_no' => $to]);
        $stay(1, 2);
        $during = $stay(2, 6);

        $warnings = $this->warnings('stay_during_rest');

        $this->assertSame([$during->id], array_column($warnings, 'item_id'));
        $this->assertStringContainsString('(2)', $warnings[0]['message']);
    }

    public function test_a_treatment_that_outlasts_the_trip_is_flagged_and_priced_for_the_trip_days_only(): void
    {
        $this->assertEquals(150, $this->cost()['anchor_cost']);
        $this->assertSame([], $this->warnings('treatment_exceeds_trip'));

        $this->plan->update(['treatment_day' => 5, 'cost_summary' => null]);

        $this->assertEquals(100, $this->cost()['anchor_cost']);
        $this->assertStringContainsString('(عدد الأيام الإضافية: 1)', $this->warnings('treatment_exceeds_trip')[0]['message']);
    }

    public function test_a_changed_treatment_refreshes_the_advice_of_existing_plans(): void
    {
        $this->visit(4, 'normal', 'سوق قديم');
        $this->assertCount(1, $this->warnings('activity_not_allowed'));

        $this->travel(1)->minutes();
        $this->clinic->replaceTreatmentPhases([['days' => 3, 'max_activity' => 'normal']]);

        $this->assertSame([], $this->warnings('activity_not_allowed'));
        $this->actingAs($this->plan->user)->getJson(route('plans.show', $this->plan))->assertJsonPath('data.anchor_service.treatment_phases', [['days' => 3, 'max_activity' => 'normal']]);
    }

    public function test_a_service_without_phases_gives_no_advice(): void
    {
        $this->clinic->treatmentPhases()->delete();
        $this->visit(2, 'active', 'قلعة عالية');

        $this->assertSame([], $this->warnings('activity_not_allowed'));
        $this->assertEquals(50, $this->cost()['anchor_cost']);
    }
}
