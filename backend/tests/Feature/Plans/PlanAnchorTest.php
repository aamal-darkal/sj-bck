<?php

namespace Tests\Feature\Plans;

use App\Models\Category;
use App\Models\Plan;
use App\Models\PlanCommitment;
use App\Models\PlanItem;
use App\Models\PublicPlace;
use App\Models\Service;
use App\Models\ServicePeriod;
use App\Models\ServiceTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlanAnchorTest extends TestCase
{
    use RefreshDatabase;

    private User $tourist;

    private Service $hospital;

    private Service $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tourist = User::factory()->tourist()->create();
        $this->hospital = $this->scheduledService('medical', ['name' => 'جلسات العلاج الفيزيائي', 'price' => 20]);
        $this->school = $this->scheduledService('educational', ['name' => 'دورة الخط العربي', 'pricing_unit' => 'per_session', 'price' => 20]);
    }

    /**
     * Sundays at 09:00 and 11:00, and every day from 2027-01-04 at 16:00.
     */
    private function scheduledService(string $tripType, array $attributes): Service
    {
        $service = $this->anchorService($tripType, $attributes);
        $periods = [
            ['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '10:00', 'note' => 'موعد صباحي'],
            ['day_of_week' => 1, 'start_time' => '11:00', 'end_time' => '12:00'],
            ['day_of_week' => null, 'start_date' => '2027-01-04', 'end_date' => '2027-01-10', 'start_time' => '16:00', 'end_time' => '17:00'],
            ['day_of_week' => 1, 'end_date' => '2026-12-31', 'start_time' => '13:00', 'end_time' => '14:00'],
            ['kind' => 'free', 'day_of_week' => 0, 'start_time' => '09:00', 'end_time' => '17:00'],
        ];

        foreach ($periods as $period) {
            ServicePeriod::factory()->for($service)->create($period);
        }

        return $service;
    }

    private function anchorService(string $tripType, array $attributes = []): Service
    {
        $category = Category::factory()->create();
        $category->tripTypes()->create(['trip_type' => $tripType, 'is_anchor' => true]);

        return Service::factory()
            ->for(ServiceTemplate::factory()->for($category), 'template')
            ->create(['latitude' => 33.512, 'longitude' => 36.305, ...$attributes]);
    }

    /**
     * 2027-01-02 is a Saturday: day 1 Saturday, day 2 Sunday (weekday 1), day 3 Monday.
     */
    private function plan(array $attributes = []): Plan
    {
        return Plan::factory()->for($this->tourist)->create([
            'trip_type' => 'medical',
            'start_date' => '2027-01-02',
            'duration_days' => 3,
            ...$attributes,
        ]);
    }

    private function planPayload(Plan $plan, array $changes = []): array
    {
        return [
            'title' => $plan->title,
            'trip_type' => $plan->trip_type,
            'start_date' => $plan->start_date->toDateString(),
            'duration_days' => $plan->duration_days,
            'travellers' => $plan->travellers,
            ...$changes,
        ];
    }

    private function studyPlan(array $attributes = []): Plan
    {
        return $this->plan(['trip_type' => 'educational', ...$attributes]);
    }

    private function setAnchor(Plan $plan, ?Service $service = null, ?int $treatmentDay = 2)
    {
        return $this->actingAs($this->tourist)->putJson(route('plans.anchor.update', $plan), [
            'service_id' => ($service ?? ($plan->trip_type === 'educational' ? $this->school : $this->hospital))->id,
            'treatment_day' => $treatmentDay,
        ]);
    }

    public function test_anchor_services_are_the_visible_services_of_anchor_categories_for_the_trip_type(): void
    {
        $this->anchorService('medical', ['is_visible' => false]);
        Service::factory()->create();

        $this->actingAs($this->tourist)
            ->getJson(route('plans.anchor-services', $this->plan()))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->hospital->id);

        $this->actingAs($this->tourist)
            ->getJson(route('plans.anchor-services', $this->plan(['trip_type' => 'tourism'])))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['trip_type' => 'الخدمة الأساسية متاحة للرحلات العلاجية والتعليمية فقط.']);
    }

    public function test_a_study_plan_takes_every_period_within_the_trip(): void
    {
        $this->setAnchor($this->studyPlan())
            ->assertOk()
            ->assertJsonPath('data.anchor_service.name', 'دورة الخط العربي')
            ->assertJsonPath('data.treatment_day', null)
            ->assertJsonCount(3, 'data.commitments')
            ->assertJsonPath('data.commitments.0.title', 'موعد صباحي')
            ->assertJsonPath('data.commitments.0.day_no', 2)
            ->assertJsonPath('data.commitments.0.start_time', '09:00')
            ->assertJsonPath('data.commitments.0.kind', 'study_period')
            ->assertJsonPath('data.commitments.0.source', 'service')
            ->assertJsonPath('data.commitments.1.title', 'دورة الخط العربي')
            ->assertJsonPath('data.commitments.1.start_time', '11:00')
            ->assertJsonPath('data.commitments.2.day_no', 3)
            ->assertJsonPath('data.commitments.2.date', '2027-01-04')
            ->assertJsonPath('data.cost.anchor_cost', 60)
            ->assertJsonPath('data.cost.items_cost', 60);
    }

    public function test_a_medical_plan_takes_one_appointment_on_the_treatment_day(): void
    {
        $this->setAnchor($this->plan())
            ->assertOk()
            ->assertJsonPath('data.treatment_day', 2)
            ->assertJsonCount(1, 'data.commitments')
            ->assertJsonPath('data.commitments.0.title', 'موعد صباحي')
            ->assertJsonPath('data.commitments.0.kind', 'medical_appointment')
            ->assertJsonPath('data.commitments.0.day_no', 2)
            ->assertJsonPath('data.commitments.0.start_time', '09:00')
            ->assertJsonPath('data.cost.anchor_cost', 20);

        $this->setAnchor($this->plan(), treatmentDay: 3)
            ->assertJsonCount(1, 'data.commitments')
            ->assertJsonPath('data.commitments.0.start_time', '16:00');
    }

    public function test_the_treatment_day_is_required_within_the_trip_and_open_for_appointments(): void
    {
        $this->setAnchor($this->plan(), treatmentDay: null)->assertJsonValidationErrors(['treatment_day' => 'حقل يوم بدء العلاج مطلوب.']);
        $this->setAnchor($this->plan(), treatmentDay: 4)->assertJsonValidationErrors('treatment_day');
        $this->setAnchor($this->plan(), treatmentDay: 1)
            ->assertJsonValidationErrors(['treatment_day' => 'لا موعد متاحاً في هذا اليوم. الأيام المتاحة ضمن رحلتك: 2، 3.']);
        $this->setAnchor($this->plan(['duration_days' => 1]), treatmentDay: 1)
            ->assertJsonValidationErrors(['treatment_day' => 'لا مواعيد متاحة لهذه الخدمة ضمن تواريخ رحلتك. غيّر تواريخ الخطة أو اختر خدمة أخرى.']);

        $unscheduled = $this->anchorService('medical');
        $this->setAnchor($this->plan(), $unscheduled, treatmentDay: 1)->assertOk()->assertJsonCount(0, 'data.commitments');
    }

    public function test_a_plan_keeps_its_treatment_day_when_shortened_and_warns_when_moved_off_the_appointments(): void
    {
        $plan = $this->plan();
        $this->setAnchor($plan)->assertOk();

        $this->putJson(route('plans.update', $plan), $this->planPayload($plan, ['duration_days' => 1]))
            ->assertJsonValidationErrors(['duration_days' => 'يبدأ العلاج في اليوم 2؛ غيّر يوم بدئه قبل تقصير الخطة.']);

        $warnings = $this->putJson(route('plans.update', $plan), $this->planPayload($plan, ['start_date' => '2027-02-01']))
            ->assertOk()
            ->assertJsonCount(0, 'data.commitments')
            ->json('data.cost.warnings');

        $this->assertContains('treatment_day_unavailable', array_column($warnings, 'code'));
    }

    public function test_a_price_per_session_is_counted_once_and_flagged(): void
    {
        $this->hospital->update(['pricing_unit' => 'per_session']);

        $response = $this->setAnchor($this->plan())->assertJsonPath('data.cost.anchor_cost', 20);

        $this->assertContains('session_price', array_column($response->json('data.cost.warnings'), 'code'));
    }

    public function test_an_educational_anchor_gives_study_periods(): void
    {
        $school = $this->anchorService('educational', ['pricing_unit' => 'per_day', 'price' => 15]);
        ServicePeriod::factory()->for($school)->create(['day_of_week' => null, 'start_time' => '08:00', 'end_time' => '12:00']);
        ServicePeriod::factory()->for($school)->create(['day_of_week' => null, 'start_time' => '13:00', 'end_time' => '15:00']);
        $plan = $this->plan(['trip_type' => 'educational', 'travellers' => 2]);

        $this->setAnchor($plan, $school)
            ->assertOk()
            ->assertJsonCount(6, 'data.commitments')
            ->assertJsonPath('data.commitments.0.kind', 'study_period')
            ->assertJsonPath('data.cost.anchor_cost', 45);
    }

    public function test_only_fitting_services_can_anchor_a_medical_or_educational_plan(): void
    {
        $this->setAnchor($this->plan(['trip_type' => 'tourism']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['service_id' => 'الخدمة الأساسية متاحة للرحلات العلاجية والتعليمية فقط.']);

        foreach ([$this->anchorService('educational'), $this->anchorService('medical', ['is_visible' => false]), Service::factory()->create()] as $service) {
            $this->setAnchor($this->plan(), $service)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['service_id' => 'هذه الخدمة لا تصلح خدمةً أساسية لهذا النوع من الرحلات.']);
        }
    }

    public function test_tourists_cannot_reach_another_tourists_anchor(): void
    {
        $plan = Plan::factory()->create(['trip_type' => 'medical']);

        $this->setAnchor($plan)->assertNotFound();
        $this->actingAs($this->tourist)->deleteJson(route('plans.anchor.destroy', $plan))->assertNotFound();
        $this->actingAs($this->tourist)->getJson(route('plans.anchor-services', $plan))->assertNotFound();
    }

    public function test_service_commitments_follow_the_plan_dates_and_manual_ones_are_kept(): void
    {
        $plan = $this->studyPlan(['duration_days' => 2]);
        $this->setAnchor($plan)->assertJsonCount(2, 'data.commitments');
        $manual = PlanCommitment::factory()->for($plan)->create(['start_at' => '2027-01-03 18:00', 'end_at' => '2027-01-03 19:00']);

        $this->actingAs($this->tourist)
            ->putJson(route('plans.update', $plan), $this->planPayload($plan, ['duration_days' => 3]))
            ->assertOk()
            ->assertJsonCount(4, 'data.commitments');

        $this->actingAs($this->tourist)
            ->deleteJson(route('plans.anchor.destroy', $plan))
            ->assertOk()
            ->assertJsonPath('data.anchor_service', null)
            ->assertJsonCount(1, 'data.commitments')
            ->assertJsonPath('data.commitments.0.id', $manual->id);
    }

    public function test_reading_a_plan_rebuilds_commitments_after_the_anchor_schedule_changed(): void
    {
        $plan = $this->studyPlan();
        $this->setAnchor($plan)->assertJsonCount(3, 'data.commitments');
        $manual = PlanCommitment::factory()->for($plan)->create(['start_at' => '2027-01-02 18:00', 'end_at' => '2027-01-02 19:00']);

        $read = fn () => $this->actingAs($this->tourist)->getJson(route('plans.show', $plan))->assertOk();
        $this->assertNotContains('commitments_changed', array_column($read()->json('data.cost.warnings'), 'code'));

        $this->travel(1)->minutes();
        $periods = $this->school->periods()->get();
        $periods->first(fn (ServicePeriod $period): bool => str_starts_with($period->start_time, '09:00'))->update(['start_time' => '08:00', 'end_time' => '08:45']);
        $periods->first(fn (ServicePeriod $period): bool => str_starts_with($period->start_time, '11:00'))->delete();

        $response = $read()
            ->assertJsonCount(3, 'data.commitments')
            ->assertJsonPath('data.commitments.0.id', $manual->id)
            ->assertJsonPath('data.commitments.1.start_time', '08:00')
            ->assertJsonPath('data.commitments.1.end_time', '08:45')
            ->assertJsonPath('data.cost.anchor_cost', 40);
        $this->assertSame(
            'تغيّر جدول الخدمة الأساسية، فحُدّثت مواعيدها في الخطة. راجع أيامك.',
            collect($response->json('data.cost.warnings'))->firstWhere('code', 'commitments_changed')['message'],
        );

        $ids = array_column($response->json('data.commitments'), 'id');
        $this->assertSame($ids, array_column($read()->json('data.commitments'), 'id'), 'an unchanged schedule is not rebuilt');
    }

    public function test_changing_the_trip_type_drops_an_anchor_that_no_longer_fits(): void
    {
        $plan = $this->plan();
        $this->setAnchor($plan);

        $this->actingAs($this->tourist)
            ->putJson(route('plans.update', $plan), $this->planPayload($plan->fresh(), ['trip_type' => 'tourism']))
            ->assertOk()
            ->assertJsonPath('data.anchor_service_id', null)
            ->assertJsonPath('data.treatment_day', null)
            ->assertJsonCount(0, 'data.commitments')
            ->assertJsonPath('data.cost.anchor_cost', null);
    }

    public function test_plan_dates_cannot_move_away_from_a_manual_commitment(): void
    {
        $plan = $this->plan();
        PlanCommitment::factory()->for($plan)->create(['title' => 'موعد الطبيب', 'start_at' => '2027-01-04 10:00', 'end_at' => '2027-01-04 11:00']);

        $this->actingAs($this->tourist)
            ->putJson(route('plans.update', $plan), $this->planPayload($plan, ['duration_days' => 2]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['duration_days' => 'الموعد «موعد الطبيب» في 2027-01-04 سيقع خارج الرحلة؛ عدّله أو احذفه أولاً.']);

        $this->actingAs($this->tourist)
            ->putJson(route('plans.update', $plan), $this->planPayload($plan, ['start_date' => '2027-01-05']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_date');
    }

    public function test_items_are_added_only_after_the_hospital_or_institute_is_chosen(): void
    {
        $freeTime = ['item_type' => 'free_time', 'day_no' => 1, 'start_time' => '10:00', 'end_time' => '11:00'];
        $medical = $this->plan();
        $educational = $this->plan(['trip_type' => 'educational']);

        $this->actingAs($this->tourist)->postJson(route('plans.items.store', $medical), $freeTime)
            ->assertJsonValidationErrors(['item_type' => 'اختر المشفى أو المركز الطبي للخطة قبل إضافة أي شيء إليها.']);
        $this->postJson(route('plans.items.store', $educational), $freeTime)
            ->assertJsonValidationErrors(['item_type' => 'اختر الجهة التعليمية للخطة قبل إضافة أي شيء إليها.']);

        $this->setAnchor($medical)->assertOk();
        $this->postJson(route('plans.items.store', $medical), $freeTime)->assertOk()->assertJsonCount(1, 'data.items');
    }

    public function test_an_anchor_that_clashes_with_items_keeps_them_and_warns(): void
    {
        $plan = $this->plan();
        $place = PublicPlace::factory()->create(['name' => 'سوق الحميدية', 'is_always_open' => true]);
        PlanItem::factory()->for($plan)->create(['place_id' => $place->id, 'day_no' => 2, 'start_time' => '09:30', 'end_time' => '10:30']);

        $warnings = collect($this->setAnchor($plan)->assertOk()->assertJsonCount(1, 'data.items')->json('data.cost.warnings'));

        $conflict = $warnings->firstWhere('code', 'commitment_conflict');
        $this->assertSame('الموعد «موعد صباحي» في اليوم 2 (09:00–10:00) يتداخل مع: سوق الحميدية. انقل هذه العناصر إلى وقت آخر.', $conflict['message']);
        $this->assertCount(1, $warnings->where('code', 'commitment_conflict'));
    }

    public function test_each_session_is_a_stop_and_staying_at_the_anchor_adds_no_distance(): void
    {
        config(['services.osrm.url' => 'https://osrm.test']);
        Http::fake(function ($request) {
            $stops = count(explode(';', explode('/route/v1/driving/', parse_url($request->url(), PHP_URL_PATH))[1]));

            return Http::response(['code' => 'Ok', 'routes' => [['legs' => array_fill(0, $stops - 1, ['distance' => 2000, 'duration' => 360])]]]);
        });
        $plan = $this->studyPlan(['duration_days' => 2, 'start_latitude' => 33.5138, 'start_longitude' => 36.2765]);

        $response = $this->setAnchor($plan)->assertOk();
        $commitments = $response->json('data.commitments');
        $legs = $response->json('data.cost.days.1.legs');

        $this->assertSame([$commitments[0]['id'], $commitments[1]['id'], null], array_column($legs, 'to_commitment_id'));
        $this->assertEquals([2, 0, 2], array_column($legs, 'distance_km'));
        $this->assertEquals(4, $response->json('data.cost.transport_km'));
        $this->assertSame([], $response->json('data.cost.days.0.legs'));
    }
}
