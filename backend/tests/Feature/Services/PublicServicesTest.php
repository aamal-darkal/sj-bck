<?php

namespace Tests\Feature\Services;

use App\Models\Category;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\ServiceTemplate;
use App\Models\SubCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicServicesTest extends TestCase
{
    use RefreshDatabase;

    private function service(array $attributes = [], ?ProviderProfile $provider = null, ?ServiceTemplate $template = null): Service
    {
        $provider ??= ProviderProfile::factory()->create();
        $template ??= ServiceTemplate::factory()->for($provider->mainCategory)->create();

        return Service::factory()->for($template, 'template')->for($provider, 'provider')->create($attributes);
    }

    public function test_only_visible_services_of_approved_active_providers_are_listed(): void
    {
        $shown = $this->service(['name' => 'غرفة مزدوجة']);
        $this->service(['is_visible' => false]);
        $this->service(provider: ProviderProfile::factory()->pending()->create());
        $blocked = ProviderProfile::factory()->create();
        $blocked->user->forceFill(['status' => 'blocked'])->save();
        $this->service(provider: $blocked);

        $this->getJson(route('services.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $shown->id)
            ->assertJsonPath('data.0.provider_name', $shown->provider->business_name);
    }

    public function test_services_are_filtered_by_category_sub_category_and_search(): void
    {
        $hotel = Category::factory()->create();
        $apartments = SubCategory::factory()->for($hotel)->create();
        $provider = ProviderProfile::factory()->create(['main_category_id' => $hotel->id, 'business_name' => 'فندق الياسمين']);
        $room = $this->service(['name' => 'غرفة'], $provider, ServiceTemplate::factory()->for($hotel)->create());
        $flat = $this->service(['name' => 'شقة'], $provider, ServiceTemplate::factory()->for($hotel)->create(['sub_category_id' => $apartments->id]));
        $this->service(['name' => 'كشف طبي']);

        $ids = fn (array $query): array => collect($this->getJson(route('services.index', $query))->assertOk()->json('data'))->pluck('id')->sort()->values()->all();

        $this->assertSame([$room->id, $flat->id], $ids(['category_id' => $hotel->id]));
        $this->assertSame([$flat->id], $ids(['sub_category_id' => $apartments->id]));
        $this->assertSame([$room->id, $flat->id], $ids(['search' => 'الياسمين']));
    }

    public function test_near_returns_located_services_by_distance(): void
    {
        $close = $this->service(['latitude' => 33.5120, 'longitude' => 36.3070]);
        $far = $this->service(['latitude' => 33.5500, 'longitude' => 36.2900]);
        $this->service(['latitude' => null, 'longitude' => null]);

        $this->getJson(route('services.index', ['near' => '33.5110,36.3060', 'radius_km' => 10]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $close->id)
            ->assertJsonPath('data.1.id', $far->id);
    }

    public function test_service_details_include_template_values_and_hidden_services_are_not_found(): void
    {
        $service = $this->service();

        $this->getJson(route('services.show', $service))
            ->assertOk()
            ->assertJsonPath('data.template_name', $service->template->name)
            ->assertJsonStructure(['data' => ['values', 'interest_ids']]);

        $service->update(['is_visible' => false]);
        $this->getJson(route('services.show', $service))->assertNotFound();
    }
}
