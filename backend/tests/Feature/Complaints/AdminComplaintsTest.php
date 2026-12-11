<?php

namespace Tests\Feature\Complaints;

use App\Models\Complaint;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminComplaintsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Complaint $complaint;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->complaint = Complaint::factory()->create();
    }

    public function test_the_admin_sees_the_type_of_each_complaint(): void
    {
        Complaint::factory()->create();
        Complaint::factory()->aboutProvider(ProviderProfile::factory()->create())->create();

        $this->actingAs(User::factory()->admin()->create())->getJson(route('admin.complaints.index'))
            ->assertOk()
            ->assertJsonPath('data.0.type', 'provider')
            ->assertJsonPath('data.0.service', null)
            ->assertJsonPath('data.1.type', 'service');
    }

    public function test_only_admins_reach_complaints(): void
    {
        $others = [$this->complaint->user, $this->complaint->provider->user];

        foreach ($others as $user) {
            $this->actingAs($user)->getJson(route('admin.complaints.index'))->assertForbidden();
            $this->actingAs($user)->getJson(route('admin.complaints.show', $this->complaint))->assertForbidden();
            $this->actingAs($user)->patchJson(route('admin.complaints.update', $this->complaint), ['status' => 'resolved'])->assertForbidden();
        }

        $this->assertSame('open', $this->complaint->fresh()->status);
    }

    public function test_complaints_can_be_filtered_by_status_and_provider(): void
    {
        $resolved = Complaint::factory()->resolvedBy($this->admin)->create();
        $sameProvider = Complaint::factory()->forService(Service::factory()->for($this->complaint->provider, 'provider')->create())->create();

        $this->actingAs($this->admin)->getJson(route('admin.complaints.index', ['status' => 'resolved']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $resolved->id);

        $ids = collect($this->actingAs($this->admin)->getJson(route('admin.complaints.index', ['provider_id' => $this->complaint->provider_id]))->json('data'))->pluck('id');
        $this->assertEqualsCanonicalizing([$this->complaint->id, $sameProvider->id], $ids->all());
    }

    public function test_the_details_link_to_the_tourist_and_the_providers_account(): void
    {
        $this->actingAs($this->admin)->getJson(route('admin.complaints.show', $this->complaint))
            ->assertOk()
            ->assertJsonPath('data.user.name', $this->complaint->user->name)
            ->assertJsonPath('data.provider.user_id', $this->complaint->provider->user_id)
            ->assertJsonPath('data.provider.email', $this->complaint->provider->user->email)
            ->assertJsonPath('data.service.id', $this->complaint->service_id)
            ->assertJsonPath('data.reason.label', $this->complaint->reason->label);
    }

    public function test_an_admin_resolves_a_complaint(): void
    {
        $this->actingAs($this->admin)->patchJson(route('admin.complaints.update', $this->complaint), ['status' => 'resolved', 'admin_note' => 'تم إنذار المزوّد.'])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.admin_note', 'تم إنذار المزوّد.')
            ->assertJsonPath('data.handled_by_name', $this->admin->name);

        $this->actingAs($this->complaint->user)->getJson(route('complaints.index'))
            ->assertJsonPath('data.0.admin_note', 'تم إنذار المزوّد.');
    }

    public function test_rejecting_needs_a_note_and_the_input_is_validated(): void
    {
        $invalid = [
            ['status' => 'rejected'],
            ['status' => 'open'],
            ['status' => 'resolved', 'admin_note' => str_repeat('أ', 1001)],
            [],
        ];

        foreach ($invalid as $payload) {
            $this->actingAs($this->admin)->patchJson(route('admin.complaints.update', $this->complaint), $payload)->assertUnprocessable();
        }

        $this->assertSame('open', $this->complaint->fresh()->status);
    }

    public function test_a_closed_complaint_cannot_be_closed_again(): void
    {
        $this->actingAs($this->admin)->patchJson(route('admin.complaints.update', $this->complaint), ['status' => 'rejected', 'admin_note' => 'لا دليل.'])
            ->assertOk();

        $other = User::factory()->admin()->create();
        $this->actingAs($other)->patchJson(route('admin.complaints.update', $this->complaint), ['status' => 'resolved', 'admin_note' => 'تغيير'])
            ->assertConflict();

        $complaint = $this->complaint->fresh();
        $this->assertSame(['rejected', 'لا دليل.', $this->admin->id], [$complaint->status, $complaint->admin_note, $complaint->handled_by]);
    }

    public function test_a_complaint_closed_meanwhile_by_another_admin_answers_409(): void
    {
        $loaded = Complaint::findOrFail($this->complaint->id);
        Complaint::whereKey($loaded->id)->update(['status' => 'resolved', 'handled_by' => $this->admin->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->patchJson(route('admin.complaints.update', $loaded), ['status' => 'rejected', 'admin_note' => 'متأخر'])
            ->assertConflict();

        $this->assertSame('resolved', $loaded->fresh()->status);
    }
}
