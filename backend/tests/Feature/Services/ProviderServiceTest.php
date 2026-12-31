<?php

namespace Tests\Feature\Services;

use App\Models\Governorate;
use App\Models\Interest;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\ServiceTemplate;
use App\Models\SubCategory;
use App\Models\TemplateField;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProviderProfile $provider;

    private ServiceTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = ProviderProfile::factory()->create();
        $this->template = ServiceTemplate::factory()->for($this->provider->mainCategory)->create(['requires_location' => true]);

        $fields = [
            ['room_type', 'select', true, ['مفردة', 'مزدوجة']],
            ['capacity', 'number', true, null],
            ['breakfast_included', 'boolean', true, null],
            ['check_in_time', 'time', false, null],
            ['open_until', 'date', false, null],
            ['menu_url', 'url', false, null],
            ['amenities', 'text', false, null],
        ];

        foreach ($fields as $order => [$key, $type, $required, $options]) {
            TemplateField::factory()->for($this->template, 'template')->create([
                'field_key' => $key,
                'label' => "حقل {$key}",
                'data_type' => $type,
                'is_required' => $required,
                'options' => $options,
                'sort_order' => $order,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'template_id' => $this->template->id,
            'name' => 'غرفة مزدوجة',
            'price' => 95.5,
            'pricing_unit' => 'per_night',
            'latitude' => 33.5138,
            'longitude' => 36.2765,
            'estimated_duration_minutes' => null,
            'interest_ids' => [],
            'values' => [
                'room_type' => 'مزدوجة',
                'capacity' => 2,
                'breakfast_included' => false,
                'check_in_time' => '14:00',
                'amenities' => 'واي فاي',
            ],
            ...$overrides,
        ];
    }

    public function test_provider_creates_a_service_with_typed_field_values(): void
    {
        $interest = Interest::factory()->create();

        $response = $this->actingAs($this->provider->user)
            ->postJson(route('provider.services.store'), $this->payload(['interest_ids' => [$interest->id]]))
            ->assertCreated()
            ->assertJsonPath('data.template_name', $this->template->name)
            ->assertJsonPath('data.is_visible', true)
            ->assertJsonPath('data.interest_ids', [$interest->id])
            ->assertJsonPath('data.values.room_type', 'مزدوجة')
            ->assertJsonPath('data.values.capacity', 2)
            ->assertJsonPath('data.values.breakfast_included', false)
            ->assertJsonPath('data.values.menu_url', null);

        $service = Service::findOrFail($response->json('data.id'));
        $this->assertSame($this->provider->id, $service->provider_id);
        $this->assertDatabaseHas('service_field_values', ['service_id' => $service->id, 'value' => '0']);
        $this->assertSame(5, $service->fieldValues()->count());
    }

    public function test_required_fields_and_types_are_checked_with_field_labels(): void
    {
        $this->actingAs($this->provider->user)
            ->postJson(route('provider.services.store'), $this->payload(['values' => [
                'room_type' => 'جناح',
                'capacity' => 'كثير',
                'check_in_time' => '2pm',
                'open_until' => '2027/01/01',
                'menu_url' => 'not a url',
            ]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'values.room_type',
                'values.capacity',
                'values.breakfast_included' => 'حقل حقل breakfast_included مطلوب.',
                'values.check_in_time',
                'values.open_until',
                'values.menu_url',
            ]);
    }

    public function test_unknown_field_keys_are_rejected(): void
    {
        $values = $this->payload()['values'];

        $this->actingAs($this->provider->user)
            ->postJson(route('provider.services.store'), $this->payload(['values' => [...$values, 'pool' => true]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('values');
    }

    public function test_location_is_required_only_when_the_template_needs_it(): void
    {
        $this->actingAs($this->provider->user)
            ->postJson(route('provider.services.store'), $this->payload(['latitude' => null, 'longitude' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude', 'longitude']);

        $this->template->update(['requires_location' => false]);

        $this->actingAs($this->provider->user)
            ->postJson(route('provider.services.store'), $this->payload(['latitude' => null, 'longitude' => null]))
            ->assertCreated();
    }

    public function test_provider_can_only_use_templates_available_to_them(): void
    {
        $otherCategory = ServiceTemplate::factory()->create();
        $otherSubCategory = ServiceTemplate::factory()->for($this->provider->mainCategory)->create([
            'sub_category_id' => SubCategory::factory()->for($this->provider->mainCategory)->create()->id,
        ]);

        foreach ([$otherCategory, $otherSubCategory] as $template) {
            $this->actingAs($this->provider->user)
                ->postJson(route('provider.services.store'), $this->payload(['template_id' => $template->id, 'values' => []]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('template_id');
        }
    }

    public function test_only_active_interests_can_be_tagged(): void
    {
        $inactive = Interest::factory()->create(['is_active' => false]);

        $this->actingAs($this->provider->user)
            ->postJson(route('provider.services.store'), $this->payload(['interest_ids' => [$inactive->id]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('interest_ids.0');
    }

    public function test_provider_updates_a_service_but_not_its_template(): void
    {
        $id = $this->actingAs($this->provider->user)->postJson(route('provider.services.store'), $this->payload())->json('data.id');
        $otherTemplate = ServiceTemplate::factory()->for($this->provider->mainCategory)->create();

        $this->actingAs($this->provider->user)
            ->putJson(route('provider.services.update', $id), $this->payload([
                'template_id' => $otherTemplate->id,
                'name' => 'جناح',
                'values' => ['room_type' => 'مفردة', 'capacity' => 1, 'breakfast_included' => true],
            ]))
            ->assertOk()
            ->assertJsonPath('data.template_id', $this->template->id)
            ->assertJsonPath('data.name', 'جناح')
            ->assertJsonPath('data.values.breakfast_included', true)
            ->assertJsonPath('data.values.amenities', null);

        $this->assertSame(3, Service::findOrFail($id)->fieldValues()->count());
    }

    public function test_a_required_field_added_later_must_be_filled_on_the_next_edit(): void
    {
        $id = $this->actingAs($this->provider->user)->postJson(route('provider.services.store'), $this->payload())->json('data.id');
        TemplateField::factory()->for($this->template, 'template')->create(['field_key' => 'floor', 'data_type' => 'number', 'is_required' => true]);

        $this->actingAs($this->provider->user)
            ->putJson(route('provider.services.update', $id), $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('values.floor');
    }

    public function test_provider_lists_and_reads_only_their_own_services(): void
    {
        $own = Service::factory()->for($this->template, 'template')->for($this->provider, 'provider')->create();
        $other = Service::factory()->create();

        $this->actingAs($this->provider->user)->getJson(route('provider.services.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);

        $this->actingAs($this->provider->user)->getJson(route('provider.services.show', $own))->assertOk();
        $this->actingAs($this->provider->user)->getJson(route('provider.services.show', $other))->assertNotFound();
        $this->actingAs($this->provider->user)->putJson(route('provider.services.update', $other), $this->payload())->assertNotFound();
    }

    public function test_pending_providers_and_other_roles_cannot_manage_services(): void
    {
        $pending = ProviderProfile::factory()->pending()->create();

        $this->actingAs($pending->user)->getJson(route('provider.services.index'))->assertForbidden();
        $this->actingAs(User::factory()->tourist()->create())->postJson(route('provider.services.store'), $this->payload())->assertForbidden();
    }

    public function test_a_new_service_takes_the_providers_governorate_unless_another_is_chosen(): void
    {
        [$damascus, $aleppo] = Governorate::factory()->count(2)->create();
        $this->provider->update(['governorate_id' => $damascus->id]);
        $this->actingAs($this->provider->user);

        $id = $this->postJson(route('provider.services.store'), $this->payload())
            ->assertCreated()->assertJsonPath('data.governorate_id', $damascus->id)->json('data.id');
        $this->postJson(route('provider.services.store'), $this->payload(['governorate_id' => $aleppo->id]))
            ->assertCreated()->assertJsonPath('data.governorate_id', $aleppo->id);
        $this->putJson(route('provider.services.update', $id), $this->payload(['governorate_id' => $aleppo->id]))
            ->assertOk()->assertJsonPath('data.governorate_id', $aleppo->id);
        $this->postJson(route('provider.services.store'), $this->payload(['governorate_id' => 9999]))
            ->assertUnprocessable()->assertJsonValidationErrors('governorate_id');
    }

    public function test_the_activity_level_of_a_service_is_optional(): void
    {
        $this->actingAs($this->provider->user);

        $id = $this->postJson(route('provider.services.store'), $this->payload())->assertCreated()->assertJsonPath('data.activity_level', null)->json('data.id');

        $this->putJson(route('provider.services.update', $id), $this->payload(['activity_level' => 'active']))->assertOk()->assertJsonPath('data.activity_level', 'active');
        $this->putJson(route('provider.services.update', $id), $this->payload(['activity_level' => 'none']))->assertJsonValidationErrors('activity_level');
    }

    public function test_a_medical_service_describes_its_treatment_in_phases(): void
    {
        $this->provider->mainCategory->tripTypes()->create(['trip_type' => 'medical', 'is_anchor' => true]);
        $this->actingAs($this->provider->user);
        $phases = [['days' => 1, 'max_activity' => null], ['days' => 3, 'max_activity' => 'calm']];

        $this->getJson(route('provider.service-templates.index'))->assertOk()->assertJsonPath('data.0.requires_treatment', true);
        $this->postJson(route('provider.services.store'), $this->payload())->assertJsonValidationErrors('treatment_phases');
        $this->postJson(route('provider.services.store'), $this->payload(['treatment_phases' => [['days' => 0]]]))
            ->assertJsonValidationErrors(['treatment_phases.0.days', 'treatment_phases.0.max_activity']);

        $id = $this->postJson(route('provider.services.store'), $this->payload(['treatment_phases' => $phases]))
            ->assertCreated()
            ->assertJsonPath('data.treatment_phases', $phases)
            ->json('data.id');

        $this->putJson(route('provider.services.update', $id), $this->payload(['treatment_phases' => [['days' => 2, 'max_activity' => 'active']]]))
            ->assertOk()
            ->assertJsonPath('data.treatment_phases', [['days' => 2, 'max_activity' => 'active']]);

        $this->getJson(route('services.show', $id))->assertOk()->assertJsonPath('data.treatment_phases.0.days', 2);
    }

    public function test_other_services_have_no_treatment(): void
    {
        $this->actingAs($this->provider->user);

        $this->getJson(route('provider.service-templates.index'))->assertJsonPath('data.0.requires_treatment', false);
        $this->postJson(route('provider.services.store'), $this->payload(['treatment_phases' => [['days' => 1, 'max_activity' => null]]]))
            ->assertCreated()
            ->assertJsonPath('data.treatment_phases', []);
    }
}
