<?php

namespace Tests\Feature\Complaints;

use App\Models\Complaint;
use App\Models\ComplaintReason;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TouristComplaintsTest extends TestCase
{
    use RefreshDatabase;

    private User $tourist;

    private Service $service;

    private ComplaintReason $reason;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tourist = User::factory()->tourist()->create();
        $this->service = Service::factory()->create();
        $this->reason = ComplaintReason::factory()->create();
    }

    public function test_a_tourist_files_a_complaint_about_a_service(): void
    {
        $response = $this->actingAs($this->tourist)->postJson(route('complaints.store'), $this->payload(['provider_id' => ProviderProfile::factory()->create()->id]))
            ->assertCreated()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.type', 'service')
            ->assertJsonPath('data.service.id', $this->service->id)
            ->assertJsonPath('data.provider.id', $this->service->provider_id)
            ->assertJsonPath('data.reason.id', $this->reason->id)
            ->assertJsonPath('data.admin_note', null);

        $this->assertStringNotContainsString($this->service->provider->user->email, $response->getContent());

        $complaint = Complaint::sole();
        $this->assertSame($this->service->provider_id, $complaint->provider_id);
        $this->assertSame($this->tourist->id, $complaint->user_id);
    }

    public function test_complaints_need_a_publicly_visible_service(): void
    {
        $services = [
            Service::factory()->create(['is_visible' => false]),
            Service::factory()->for(ProviderProfile::factory()->pending(), 'provider')->create(),
            Service::factory()->for(ProviderProfile::factory()->for(User::factory()->provider()->create(['status' => 'blocked'])), 'provider')->create(),
        ];

        foreach ($services as $service) {
            $this->actingAs($this->tourist)->postJson(route('complaints.store'), $this->payload(['service_id' => $service->id]))->assertNotFound();
        }

        $this->actingAs($this->tourist)->postJson(route('complaints.store'), $this->payload(['service_id' => 999999]))->assertNotFound();
        $this->assertSame(0, Complaint::count());
    }

    public function test_a_tourist_files_a_complaint_about_a_provider(): void
    {
        $provider = ProviderProfile::factory()->create();

        $this->actingAs($this->tourist)->postJson(route('complaints.store'), $this->payload(['service_id' => null, 'provider_id' => $provider->id]))
            ->assertCreated()
            ->assertJsonPath('data.type', 'provider')
            ->assertJsonPath('data.service', null)
            ->assertJsonPath('data.provider.id', $provider->id);

        $this->actingAs($this->tourist)->getJson(route('complaints.index'))->assertJsonPath('data.0.type', 'provider');
        $this->assertNull(Complaint::sole()->service_id);
    }

    public function test_complaints_need_a_publicly_visible_provider(): void
    {
        $providers = [
            ProviderProfile::factory()->pending()->create(),
            ProviderProfile::factory()->for(User::factory()->provider()->create(['status' => 'blocked']))->create(),
        ];

        foreach ([...array_map(fn (ProviderProfile $provider) => $provider->id, $providers), 999999] as $id) {
            $this->actingAs($this->tourist)->postJson(route('complaints.store'), $this->payload(['service_id' => null, 'provider_id' => $id]))->assertNotFound();
        }

        $this->assertSame(0, Complaint::count());
    }

    public function test_the_complaint_is_validated(): void
    {
        $invalid = [
            ['service_id' => null],
            ['reason_id' => 999999],
            ['text' => ''],
            ['text' => str_repeat('أ', 256)],
        ];

        foreach ($invalid as $change) {
            $this->actingAs($this->tourist)->postJson(route('complaints.store'), $this->payload($change))->assertUnprocessable();
        }

        $this->assertSame(0, Complaint::count());
    }

    public function test_only_active_tourists_can_file_complaints(): void
    {
        $this->postJson(route('complaints.store'), $this->payload())->assertUnauthorized();

        foreach ([User::factory()->provider()->create(), User::factory()->admin()->create(), User::factory()->tourist()->create(['status' => 'blocked'])] as $user) {
            $this->actingAs($user)->postJson(route('complaints.store'), $this->payload())->assertForbidden();
        }

        $this->assertSame(0, Complaint::count());
    }

    public function test_filing_is_limited_to_five_an_hour_but_listing_is_not(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->actingAs($this->tourist)->postJson(route('complaints.store'), $this->payload())->assertCreated();
        }

        $this->actingAs($this->tourist)->postJson(route('complaints.store'), $this->payload())->assertTooManyRequests();

        for ($attempt = 0; $attempt < 7; $attempt++) {
            $this->actingAs($this->tourist)->getJson(route('complaints.index'))->assertOk()->assertJsonCount(5, 'data');
        }
    }

    public function test_tourists_list_only_their_own_complaints_with_the_admin_note(): void
    {
        $own = Complaint::factory()->forService($this->service)->for($this->tourist)->create([
            'status' => 'resolved',
            'admin_note' => 'تم التواصل مع المزوّد.',
        ]);
        Complaint::factory()->forService($this->service)->create();

        $this->actingAs($this->tourist)->getJson(route('complaints.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id)
            ->assertJsonPath('data.0.admin_note', 'تم التواصل مع المزوّد.')
            ->assertJsonMissingPath('data.0.provider.email')
            ->assertJsonMissingPath('data.0.provider.user_id');
    }

    public function test_complaints_stay_listed_after_the_service_is_hidden(): void
    {
        $this->actingAs($this->tourist)->postJson(route('complaints.store'), $this->payload())->assertCreated();
        $this->service->update(['is_visible' => false]);

        $this->actingAs($this->tourist)->getJson(route('complaints.index'))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.service.name', $this->service->name);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function payload(array $changes = []): array
    {
        return [
            'service_id' => $this->service->id,
            'reason_id' => $this->reason->id,
            'text' => 'الغرفة لا تشبه الصور المعروضة.',
            ...$changes,
        ];
    }
}
