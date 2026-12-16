<?php

namespace Tests\Feature\Catalog;

use App\Models\Complaint;
use App\Models\ComplaintReason;
use App\Models\Interest;
use App\Models\TransportMode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReferenceDataManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_lists_all_interests_including_inactive_ones(): void
    {
        Interest::factory()->create(['is_active' => true]);
        Interest::factory()->create(['is_active' => false]);

        $this->actingAs(User::factory()->admin()->create())
            ->getJson(route('admin.interests.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_admin_can_create_and_update_an_interest(): void
    {
        $admin = User::factory()->admin()->create();

        $interestId = $this->actingAs($admin)->postJson(route('admin.interests.store'), [
            'short_name' => 'تاريخ',
            'question_text' => 'هل تحب زيارة المواقع الأثرية؟',
            'is_active' => true,
        ])->assertCreated()->json('data.id');

        $this->actingAs($admin)->putJson(route('admin.interests.update', $interestId), [
            'short_name' => 'تاريخ',
            'question_text' => 'هل تهتم بالتاريخ والآثار؟',
            'is_active' => false,
        ])->assertOk()->assertJsonPath('data.is_active', false);

        $this->getJson(route('catalog.interests.index'))->assertJsonCount(0, 'data');
    }

    public function test_interest_short_names_are_unique(): void
    {
        Interest::factory()->create(['short_name' => 'طبيعة']);

        $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('admin.interests.store'), [
                'short_name' => 'طبيعة',
                'question_text' => 'سؤال',
                'is_active' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('short_name');
    }

    public function test_interests_cannot_be_deleted(): void
    {
        $interest = Interest::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->deleteJson("api/admin/interests/{$interest->id}")
            ->assertMethodNotAllowed();

        $this->assertModelExists($interest);
    }

    public function test_admin_can_manage_transport_modes(): void
    {
        $admin = User::factory()->admin()->create();

        $modeId = $this->actingAs($admin)
            ->postJson(route('admin.transport-modes.store'), ['name' => 'سيارة أجرة', 'price_per_km' => 0.4, 'capacity' => 4])
            ->assertCreated()
            ->assertJsonPath('data.price_per_km', '0.40')
            ->assertJsonPath('data.capacity', 4)
            ->json('data.id');

        $this->actingAs($admin)
            ->putJson(route('admin.transport-modes.update', $modeId), ['name' => 'سيارة أجرة', 'price_per_km' => 0.5, 'capacity' => 6])
            ->assertOk()
            ->assertJsonPath('data.price_per_km', '0.50')
            ->assertJsonPath('data.capacity', 6);

        $this->actingAs($admin)->deleteJson(route('admin.transport-modes.destroy', $modeId))->assertNoContent();

        $this->assertDatabaseMissing('transport_modes', ['id' => $modeId]);
    }

    public function test_transport_mode_price_must_be_a_non_negative_amount(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('admin.transport-modes.store'), ['name' => 'حافلة', 'price_per_km' => -1, 'capacity' => 10])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('price_per_km');
    }

    public function test_transport_mode_capacity_is_required_and_between_1_and_100(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([null, 0, -2, 101, 2.5] as $capacity) {
            $this->actingAs($admin)
                ->postJson(route('admin.transport-modes.store'), ['name' => 'حافلة', 'price_per_km' => 0.5, 'capacity' => $capacity])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('capacity');
        }
    }

    public function test_transport_mode_used_by_a_plan_cannot_be_deleted(): void
    {
        $mode = TransportMode::create(['name' => 'سيارة خاصة', 'price_per_km' => 0.25]);
        DB::table('plans')->insert($this->planRow($mode));

        $this->actingAs(User::factory()->admin()->create())
            ->deleteJson(route('admin.transport-modes.destroy', $mode))
            ->assertConflict();

        $this->assertModelExists($mode);
    }

    public function test_admin_can_manage_complaint_reasons(): void
    {
        $admin = User::factory()->admin()->create();

        $reasonId = $this->actingAs($admin)
            ->postJson(route('admin.complaint-reasons.store'), ['label' => 'تأخر في الخدمة'])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($admin)
            ->putJson(route('admin.complaint-reasons.update', $reasonId), ['label' => 'تأخر كبير في الخدمة'])
            ->assertOk()
            ->assertJsonPath('data.label', 'تأخر كبير في الخدمة');

        $this->actingAs($admin)->deleteJson(route('admin.complaint-reasons.destroy', $reasonId))->assertNoContent();
    }

    public function test_complaint_reason_used_by_a_complaint_cannot_be_deleted(): void
    {
        $reason = Complaint::factory()->create()->reason;

        $this->actingAs(User::factory()->admin()->create())
            ->deleteJson(route('admin.complaint-reasons.destroy', $reason))
            ->assertConflict();

        $this->assertModelExists($reason);
    }

    public function test_non_admins_cannot_manage_reference_data(): void
    {
        $tourist = User::factory()->tourist()->create();
        $reason = ComplaintReason::factory()->create();

        $this->actingAs($tourist)->getJson(route('admin.interests.index'))->assertForbidden();
        $this->actingAs($tourist)->postJson(route('admin.transport-modes.store'), ['name' => 'حافلة', 'price_per_km' => 0.1, 'capacity' => 10])
            ->assertForbidden();
        $this->actingAs($tourist)->deleteJson(route('admin.complaint-reasons.destroy', $reason))->assertForbidden();

        $this->assertModelExists($reason);
    }

    /**
     * @return array<string, mixed>
     */
    private function planRow(TransportMode $mode): array
    {
        return [
            'user_id' => User::factory()->tourist()->create()->id,
            'transport_mode_id' => $mode->id,
            'title' => 'رحلة إلى دمشق',
            'trip_type' => 'tourism',
            'start_date' => now()->addWeek()->toDateString(),
            'duration_days' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
