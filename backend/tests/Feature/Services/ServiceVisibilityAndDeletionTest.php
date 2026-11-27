<?php

namespace Tests\Feature\Services;

use App\Models\Booking;
use App\Models\ProviderProfile;
use App\Models\Rating;
use App\Models\Service;
use App\Models\ServiceTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ServiceVisibilityAndDeletionTest extends TestCase
{
    use RefreshDatabase;

    private ProviderProfile $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = ProviderProfile::factory()->create();
    }

    private function service(): Service
    {
        return Service::factory()
            ->for(ServiceTemplate::factory()->for($this->provider->mainCategory), 'template')
            ->for($this->provider, 'provider')
            ->create();
    }

    private function addToPlan(Service $service): void
    {
        $planId = DB::table('plans')->insertGetId([
            'user_id' => User::factory()->tourist()->create()->id,
            'trip_type' => 'tourism',
            'title' => 'رحلة إلى دمشق',
            'start_date' => now()->addWeek()->toDateString(),
            'duration_days' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('plan_items')->insert([
            'plan_id' => $planId,
            'day_no' => 1,
            'sort_order' => 1,
            'item_type' => 'service',
            'service_id' => $service->id,
            'start_time' => '10:00',
            'end_time' => '11:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_provider_hides_and_shows_a_service(): void
    {
        $service = $this->service();

        $this->actingAs($this->provider->user)
            ->patchJson(route('provider.services.visibility.update', $service), ['is_visible' => false])
            ->assertOk()
            ->assertJsonPath('data.is_visible', false);

        $this->actingAs($this->provider->user)
            ->patchJson(route('provider.services.visibility.update', $service), ['is_visible' => true])
            ->assertOk()
            ->assertJsonPath('data.is_visible', true);
    }

    public function test_unused_service_can_be_deleted(): void
    {
        $service = $this->service();

        $this->actingAs($this->provider->user)->deleteJson(route('provider.services.destroy', $service))->assertNoContent();

        $this->assertModelMissing($service);
    }

    public function test_service_with_bookings_ratings_or_plan_items_cannot_be_deleted(): void
    {
        $booked = $this->service();
        Booking::factory()->for($booked)->create();
        $rated = $this->service();
        Rating::factory()->forService($rated)->create();
        $planned = $this->service();
        $this->addToPlan($planned);

        foreach ([$booked, $rated, $planned] as $service) {
            $this->actingAs($this->provider->user)->deleteJson(route('provider.services.destroy', $service))
                ->assertConflict();

            $this->assertModelExists($service);
        }
    }

    public function test_services_report_whether_they_are_in_use(): void
    {
        $used = $this->service();
        Rating::factory()->forService($used)->create();
        $unused = $this->service();

        $list = $this->actingAs($this->provider->user)->getJson(route('provider.services.index'))->assertOk()->json('data');

        $this->assertEquals([$used->id => true, $unused->id => false], collect($list)->pluck('is_in_use', 'id')->all());

        $this->actingAs($this->provider->user)->getJson(route('provider.services.show', $used))
            ->assertJsonPath('data.is_in_use', true);
    }

    public function test_providers_cannot_hide_or_delete_others_services(): void
    {
        $other = Service::factory()->create();

        $this->actingAs($this->provider->user)
            ->patchJson(route('provider.services.visibility.update', $other), ['is_visible' => false])
            ->assertNotFound();
        $this->actingAs($this->provider->user)->deleteJson(route('provider.services.destroy', $other))->assertNotFound();

        $this->assertTrue($other->fresh()->is_visible);
    }
}
