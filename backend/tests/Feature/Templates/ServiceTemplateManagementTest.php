<?php

namespace Tests\Feature\Templates;

use App\Models\Category;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\ServiceTemplate;
use App\Models\SubCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceTemplateManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(Category $category, array $overrides = []): array
    {
        return [
            'category_id' => $category->id,
            'sub_category_id' => null,
            'name' => 'غرفة فندقية',
            'description' => 'غرفة تُحجز بالليلة.',
            'requires_location' => true,
            ...$overrides,
        ];
    }

    public function test_admin_lists_templates_with_counts_and_filters_by_category(): void
    {
        $admin = User::factory()->admin()->create();
        $template = ServiceTemplate::factory()->create();
        Service::factory()->for($template, 'template')->count(2)->create();
        ServiceTemplate::factory()->create();

        $this->actingAs($admin)->getJson(route('admin.service-templates.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($admin)->getJson(route('admin.service-templates.index', ['category_id' => $template->category_id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.services_count', 2)
            ->assertJsonPath('data.0.category_name', $template->category->name);
    }

    public function test_admin_can_create_and_show_a_template(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $subCategory = SubCategory::factory()->for($category)->create();

        $id = $this->actingAs($admin)
            ->postJson(route('admin.service-templates.store'), $this->payload($category, ['sub_category_id' => $subCategory->id]))
            ->assertCreated()
            ->assertJsonPath('data.sub_category_name', $subCategory->name)
            ->assertJsonPath('data.fields', [])
            ->json('data.id');

        $this->actingAs($admin)->getJson(route('admin.service-templates.show', $id))
            ->assertOk()
            ->assertJsonPath('data.name', 'غرفة فندقية');
    }

    public function test_sub_category_must_belong_to_the_category(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('admin.service-templates.store'), $this->payload(Category::factory()->create(), [
                'sub_category_id' => SubCategory::factory()->create()->id,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sub_category_id');
    }

    public function test_unused_template_can_be_moved_to_another_category(): void
    {
        $template = ServiceTemplate::factory()->create();
        $otherCategory = Category::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->putJson(route('admin.service-templates.update', $template), $this->payload($otherCategory))
            ->assertOk()
            ->assertJsonPath('data.category_id', $otherCategory->id);
    }

    public function test_template_used_by_services_keeps_its_category_but_can_be_renamed(): void
    {
        $admin = User::factory()->admin()->create();
        $template = ServiceTemplate::factory()->create();
        Service::factory()->for($template, 'template')->create();

        $this->actingAs($admin)
            ->putJson(route('admin.service-templates.update', $template), $this->payload(Category::factory()->create()))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');

        $this->actingAs($admin)
            ->putJson(route('admin.service-templates.update', $template), $this->payload($template->category, ['name' => 'جناح فندقي']))
            ->assertOk()
            ->assertJsonPath('data.name', 'جناح فندقي');
    }

    public function test_template_used_by_services_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $used = ServiceTemplate::factory()->create();
        Service::factory()->for($used, 'template')->create();
        $unused = ServiceTemplate::factory()->create();

        $this->actingAs($admin)->deleteJson(route('admin.service-templates.destroy', $used))->assertConflict();
        $this->actingAs($admin)->deleteJson(route('admin.service-templates.destroy', $unused))->assertNoContent();

        $this->assertModelExists($used);
        $this->assertModelMissing($unused);
    }

    public function test_non_admins_cannot_manage_templates(): void
    {
        $template = ServiceTemplate::factory()->create();
        $provider = ProviderProfile::factory()->create()->user;

        $this->actingAs($provider)->getJson(route('admin.service-templates.index'))->assertForbidden();
        $this->actingAs($provider)->deleteJson(route('admin.service-templates.destroy', $template))->assertForbidden();

        $this->assertModelExists($template);
    }
}
