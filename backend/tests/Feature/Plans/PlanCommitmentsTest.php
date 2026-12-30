<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use App\Models\PlanCommitment;
use App\Models\PlanItem;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanCommitmentsTest extends TestCase
{
    use RefreshDatabase;

    private User $tourist;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tourist = User::factory()->tourist()->create();
        $this->plan = Plan::factory()->for($this->tourist)->create(['trip_type' => 'medical', 'start_date' => '2027-01-02', 'duration_days' => 3]);
    }

    private function payload(array $changes = []): array
    {
        return ['title' => 'موعد الطبيب', 'kind' => 'medical_appointment', 'day_no' => 2, 'start_time' => '10:00', 'end_time' => '11:00', ...$changes];
    }

    public function test_a_tourist_adds_edits_and_removes_a_manual_commitment(): void
    {
        $this->actingAs($this->tourist)
            ->postJson(route('plans.commitments.store', $this->plan), $this->payload())
            ->assertOk()
            ->assertJsonPath('data.commitments.0.title', 'موعد الطبيب')
            ->assertJsonPath('data.commitments.0.source', 'manual')
            ->assertJsonPath('data.commitments.0.date', '2027-01-03')
            ->assertJsonPath('data.commitments.0.day_no', 2);

        $commitment = $this->plan->commitments()->sole();
        $this->assertSame('2027-01-03 10:00:00', $commitment->start_at->toDateTimeString());

        $this->actingAs($this->tourist)
            ->putJson(route('plan-commitments.update', $commitment), $this->payload(['day_no' => 3, 'start_time' => '12:00', 'end_time' => '13:30']))
            ->assertOk()
            ->assertJsonPath('data.commitments.0.date', '2027-01-04')
            ->assertJsonPath('data.commitments.0.end_time', '13:30');

        $this->actingAs($this->tourist)
            ->deleteJson(route('plan-commitments.destroy', $commitment))
            ->assertOk()
            ->assertJsonCount(0, 'data.commitments');
    }

    public function test_a_commitment_must_be_a_valid_time_window_within_the_trip(): void
    {
        $this->actingAs($this->tourist)
            ->postJson(route('plans.commitments.store', $this->plan), $this->payload(['day_no' => 4, 'kind' => 'party']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['day_no', 'kind']);

        $this->actingAs($this->tourist)
            ->postJson(route('plans.commitments.store', $this->plan), $this->payload(['end_time' => '09:00']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_time' => 'يجب أن يكون وقت النهاية بعد وقت البداية.']);
    }

    public function test_commitments_and_items_cannot_overlap(): void
    {
        $this->plan->update(['anchor_service_id' => Service::factory()->create()->id]);
        PlanItem::factory()->for($this->plan)->create(['day_no' => 2, 'start_time' => '10:30', 'end_time' => '11:30']);
        PlanCommitment::factory()->for($this->plan)->create(['title' => 'تحليل دم', 'start_at' => '2027-01-03 14:00', 'end_at' => '2027-01-03 15:00']);

        $this->actingAs($this->tourist)
            ->postJson(route('plans.commitments.store', $this->plan), $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_time' => 'يتداخل هذا الوقت مع عنصر آخر في اليوم نفسه.']);

        $this->actingAs($this->tourist)
            ->postJson(route('plans.commitments.store', $this->plan), $this->payload(['start_time' => '14:30', 'end_time' => '15:30']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_time' => 'يتداخل هذا الوقت مع الموعد «تحليل دم» (14:00–15:00).']);

        $this->actingAs($this->tourist)
            ->postJson(route('plans.items.store', $this->plan), ['item_type' => 'free_time', 'day_no' => 2, 'start_time' => '13:00', 'end_time' => '14:15'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_time' => 'يتداخل هذا الوقت مع الموعد «تحليل دم» (14:00–15:00).']);

        $this->actingAs($this->tourist)
            ->postJson(route('plans.items.store', $this->plan), ['item_type' => 'free_time', 'day_no' => 3, 'start_time' => '14:00', 'end_time' => '15:00'])
            ->assertOk();
    }

    public function test_a_commitment_can_be_moved_within_its_own_time(): void
    {
        $commitment = PlanCommitment::factory()->for($this->plan)->create(['start_at' => '2027-01-03 10:00', 'end_at' => '2027-01-03 11:00']);

        $this->actingAs($this->tourist)
            ->putJson(route('plan-commitments.update', $commitment), $this->payload(['start_time' => '10:30', 'end_time' => '11:30']))
            ->assertOk();
    }

    public function test_commitments_from_the_anchor_schedule_cannot_be_edited_or_removed(): void
    {
        $commitment = PlanCommitment::factory()->for($this->plan)->create(['source' => 'service']);

        $this->actingAs($this->tourist)
            ->putJson(route('plan-commitments.update', $commitment), $this->payload())
            ->assertForbidden()
            ->assertJsonPath('message', 'هذا الموعد من جدول الخدمة الأساسية؛ غيّر الخدمة الأساسية لتغييره.');

        $this->actingAs($this->tourist)->deleteJson(route('plan-commitments.destroy', $commitment))->assertForbidden();
        $this->assertModelExists($commitment);
    }

    public function test_tourists_cannot_reach_another_tourists_commitments(): void
    {
        $other = Plan::factory()->create(['start_date' => '2027-01-02']);
        $commitment = PlanCommitment::factory()->for($other)->create();

        $this->actingAs($this->tourist)->postJson(route('plans.commitments.store', $other), $this->payload())->assertNotFound();
        $this->actingAs($this->tourist)->putJson(route('plan-commitments.update', $commitment), $this->payload())->assertNotFound();
        $this->actingAs($this->tourist)->deleteJson(route('plan-commitments.destroy', $commitment))->assertNotFound();
    }

    public function test_guests_and_providers_cannot_manage_commitments(): void
    {
        $this->postJson(route('plans.commitments.store', $this->plan), $this->payload())->assertUnauthorized();

        $this->actingAs(User::factory()->provider()->create())
            ->postJson(route('plans.commitments.store', $this->plan), $this->payload())
            ->assertForbidden();
    }
}
