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

    public function test_service_details_list_the_filled_template_fields_with_labels(): void
    {
        $service = $this->service();
        $fields = $service->template->fields()->createMany([
            ['field_key' => 'view', 'label' => 'الإطلالة', 'data_type' => 'text', 'sort_order' => 2],
            ['field_key' => 'beds', 'label' => 'عدد الأسرّة', 'data_type' => 'number', 'sort_order' => 1],
            ['field_key' => 'parking', 'label' => 'موقف', 'data_type' => 'boolean', 'sort_order' => 3],
        ]);
        $service->fieldValues()->createMany([
            ['field_id' => $fields[0]->id, 'value' => 'على الحديقة'],
            ['field_id' => $fields[1]->id, 'value' => '2'],
        ]);

        $this->getJson(route('services.show', $service))
            ->assertOk()
            ->assertJsonPath('data.details', [
                ['label' => 'عدد الأسرّة', 'type' => 'number', 'value' => 2],
                ['label' => 'الإطلالة', 'type' => 'text', 'value' => 'على الحديقة'],
            ]);
    }

    public function test_service_details_show_only_the_public_data_of_the_provider(): void
    {
        $provider = ProviderProfile::factory()->create(['business_name' => 'فندق الياسمين', 'main_image' => 'providers/1/main.jpg']);
        $provider->user->update(['name' => 'صاحب الحساب', 'email' => 'owner-secret@example.com']);
        $provider->user->contacts()->createMany([
            ['type' => 'website', 'value' => 'https://example.com/yasmin', 'is_public' => true],
            ['type' => 'phone', 'value' => '+963111111111', 'is_primary' => true, 'is_public' => true],
            ['type' => 'phone', 'value' => '+963999999999', 'is_public' => false],
        ]);
        $provider->workingHours()->create(['day_of_week' => 0, 'opens_at' => '09:00', 'closes_at' => '17:00']);
        $provider->images()->create(['path' => 'providers/1/lobby.jpg', 'sort_order' => 0]);
        $provider->integration()->create([
            'base_url' => 'https://booking.internal.example.com', 'status_path' => '/s/{reference}',
            'status_method' => 'GET', 'auth_token' => 'secret-integration-token',
        ]);
        $service = $this->service(provider: $provider);

        $response = $this->getJson(route('services.show', $service))
            ->assertOk()
            ->assertJsonPath('data.provider.business_name', 'فندق الياسمين')
            ->assertJsonPath('data.provider.contacts', [
                ['type' => 'phone', 'value' => '+963111111111'],
                ['type' => 'website', 'value' => 'https://example.com/yasmin'],
            ])
            ->assertJsonPath('data.provider.working_hours.0.opens_at', '09:00')
            ->assertJsonCount(1, 'data.provider.images');

        $this->assertSame(
            ['id', 'business_name', 'main_image_url', 'contacts', 'working_hours', 'images'],
            array_keys($response->json('data.provider')),
        );

        foreach (['owner-secret@example.com', 'صاحب الحساب', '+963999999999', 'booking.internal', 'secret-integration-token', $provider->integration->getRawOriginal('auth_token'), 'auth_token', 'base_url'] as $private) {
            $this->assertStringNotContainsString($private, json_encode($response->json(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $private);
        }
    }
}
