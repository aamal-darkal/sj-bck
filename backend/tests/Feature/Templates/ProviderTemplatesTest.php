<?php

namespace Tests\Feature\Templates;

use App\Models\Category;
use App\Models\ProviderProfile;
use App\Models\ServiceTemplate;
use App\Models\SubCategory;
use App\Models\TemplateField;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderTemplatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_provider_sees_general_templates_and_those_of_their_own_sub_categories_only(): void
    {
        $hotel = Category::factory()->create();
        $heritage = SubCategory::factory()->for($hotel)->create();
        $apartments = SubCategory::factory()->for($hotel)->create();
        $provider = ProviderProfile::factory()->create(['main_category_id' => $hotel->id]);
        $provider->subCategories()->attach($heritage);

        $general = ServiceTemplate::factory()->for($hotel)->create(['name' => 'أ غرفة فندقية']);
        $ownSubCategory = ServiceTemplate::factory()->for($hotel)->create(['name' => 'ب جناح تراثي', 'sub_category_id' => $heritage->id]);
        ServiceTemplate::factory()->for($hotel)->create(['name' => 'شقة فندقية', 'sub_category_id' => $apartments->id]);
        ServiceTemplate::factory()->create(['name' => 'كشف طبي']);

        $this->actingAs($provider->user)->getJson(route('provider.service-templates.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $general->id)
            ->assertJsonPath('data.1.id', $ownSubCategory->id);
    }

    public function test_provider_without_sub_categories_sees_only_general_templates(): void
    {
        $hotel = Category::factory()->create();
        $provider = ProviderProfile::factory()->create(['main_category_id' => $hotel->id]);
        $general = ServiceTemplate::factory()->for($hotel)->create();
        ServiceTemplate::factory()->for($hotel)->create(['sub_category_id' => SubCategory::factory()->for($hotel)->create()->id]);

        $this->actingAs($provider->user)->getJson(route('provider.service-templates.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $general->id);
    }

    public function test_templates_include_their_fields_in_order(): void
    {
        $provider = ProviderProfile::factory()->create();
        $template = ServiceTemplate::factory()->for($provider->mainCategory)->create();
        TemplateField::factory()->for($template, 'template')->create(['field_key' => 'second', 'sort_order' => 1]);
        TemplateField::factory()->for($template, 'template')->select()->create(['field_key' => 'first', 'sort_order' => 0, 'is_required' => true]);

        $this->actingAs($provider->user)->getJson(route('provider.service-templates.index'))
            ->assertOk()
            ->assertJsonPath('data.0.fields.0.field_key', 'first')
            ->assertJsonPath('data.0.fields.0.is_required', true)
            ->assertJsonPath('data.0.fields.0.options', ['مفردة', 'مزدوجة'])
            ->assertJsonPath('data.0.fields.1.field_key', 'second');
    }

    public function test_pending_providers_and_other_roles_cannot_list_provider_templates(): void
    {
        $pending = ProviderProfile::factory()->pending()->create();

        $this->actingAs($pending->user)->getJson(route('provider.service-templates.index'))
            ->assertForbidden()
            ->assertJsonPath('account_status', 'pending');

        $this->actingAs(User::factory()->tourist()->create())->getJson(route('provider.service-templates.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->getJson(route('provider.service-templates.index'))->assertForbidden();
    }
}
