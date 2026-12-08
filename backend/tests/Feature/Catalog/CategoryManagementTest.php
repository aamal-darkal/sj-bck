<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\GroupTrip;
use App\Models\ProviderProfile;
use App\Models\ServiceTemplate;
use App\Models\SubCategory;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_category_with_trip_types(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('admin.categories.store'), [
                'name' => 'مشفى',
                'trip_types' => [
                    ['trip_type' => 'medical', 'is_anchor' => true],
                    ['trip_type' => 'tourism', 'is_anchor' => false],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'مشفى')
            ->assertJsonCount(2, 'data.trip_types');

        $this->assertDatabaseHas('category_trip_types', ['trip_type' => 'medical', 'is_anchor' => true]);
    }

    public function test_tourism_cannot_be_an_anchor_trip_type(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('admin.categories.store'), [
                'name' => 'متحف',
                'trip_types' => [['trip_type' => 'tourism', 'is_anchor' => true]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('trip_types.0.is_anchor');
    }

    public function test_category_names_are_unique_and_trip_types_are_not_repeated(): void
    {
        Category::factory()->create(['name' => 'فندق']);

        $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('admin.categories.store'), [
                'name' => 'فندق',
                'trip_types' => [
                    ['trip_type' => 'tourism', 'is_anchor' => false],
                    ['trip_type' => 'tourism', 'is_anchor' => false],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'trip_types.0.trip_type']);
    }

    public function test_admin_can_rename_a_category_and_replace_its_trip_types(): void
    {
        $category = Category::factory()->create(['name' => 'معهد']);
        $category->tripTypes()->create(['trip_type' => 'tourism', 'is_anchor' => false]);

        $this->actingAs(User::factory()->admin()->create())
            ->putJson(route('admin.categories.update', $category), [
                'name' => 'معهد لغات',
                'trip_types' => [['trip_type' => 'educational', 'is_anchor' => true]],
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'معهد لغات')
            ->assertJsonPath('data.trip_types', [['trip_type' => 'educational', 'is_anchor' => true]]);

        $this->assertDatabaseMissing('category_trip_types', ['category_id' => $category->id, 'trip_type' => 'tourism']);
    }

    public function test_keeping_the_same_name_on_update_is_allowed(): void
    {
        $category = Category::factory()->create(['name' => 'فندق']);

        $this->actingAs(User::factory()->admin()->create())
            ->putJson(route('admin.categories.update', $category), [
                'name' => 'فندق',
                'trip_types' => [['trip_type' => 'tourism', 'is_anchor' => false]],
            ])
            ->assertOk();
    }

    public function test_group_trips_flag_defaults_to_off_and_can_be_set_on_create_and_update(): void
    {
        $admin = User::factory()->admin()->create();
        $tripTypes = [['trip_type' => 'tourism', 'is_anchor' => false]];

        $id = $this->actingAs($admin)
            ->postJson(route('admin.categories.store'), ['name' => 'مكتب أ', 'trip_types' => $tripTypes])
            ->assertCreated()
            ->assertJsonPath('data.offers_group_trips', false)
            ->json('data.id');

        $this->actingAs($admin)
            ->putJson(route('admin.categories.update', $id), ['name' => 'مكتب أ', 'offers_group_trips' => true, 'trip_types' => $tripTypes])
            ->assertOk()
            ->assertJsonPath('data.offers_group_trips', true);

        $this->actingAs($admin)
            ->putJson(route('admin.categories.update', $id), ['name' => 'مكتب ب', 'trip_types' => $tripTypes])
            ->assertOk()
            ->assertJsonPath('data.offers_group_trips', true);
    }

    public function test_flag_can_be_removed_while_no_provider_of_the_category_has_a_trip(): void
    {
        $category = Category::factory()->create(['offers_group_trips' => true]);
        ProviderProfile::factory()->create(['main_category_id' => $category->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->putJson(route('admin.categories.update', $category), [
                'name' => $category->name,
                'offers_group_trips' => false,
                'trip_types' => [['trip_type' => 'tourism', 'is_anchor' => false]],
            ])
            ->assertOk()
            ->assertJsonPath('data.offers_group_trips', false);
    }

    public function test_flag_cannot_be_removed_while_a_provider_of_the_category_has_a_trip(): void
    {
        $category = Category::factory()->create(['offers_group_trips' => true]);
        $office = ProviderProfile::factory()->create(['main_category_id' => $category->id]);
        GroupTrip::factory()->create(['provider_id' => $office->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->putJson(route('admin.categories.update', $category), [
                'name' => 'اسم جديد',
                'offers_group_trips' => false,
                'trip_types' => [['trip_type' => 'tourism', 'is_anchor' => false]],
            ])
            ->assertConflict()
            ->assertJsonPath('message', 'لا يمكن إلغاء رحلات المجموعات لهذا التصنيف لأن لدى مزوديه رحلات منشورة.');

        $this->assertTrue($category->fresh()->offers_group_trips);
        $this->assertDatabaseMissing('categories', ['name' => 'اسم جديد']);
    }

    public function test_seeded_tourism_office_category_offers_group_trips(): void
    {
        $this->seed(CategorySeeder::class);

        $this->assertTrue(Category::where('name', 'مكتب سياحي')->firstOrFail()->offers_group_trips);
        $this->assertSame(1, Category::where('offers_group_trips', true)->count());
    }

    public function test_unused_category_can_be_deleted(): void
    {
        $category = Category::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->deleteJson(route('admin.categories.destroy', $category))
            ->assertNoContent();

        $this->assertModelMissing($category);
    }

    public function test_category_used_by_a_provider_or_template_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $withProvider = ProviderProfile::factory()->create()->mainCategory;
        $withTemplate = ServiceTemplate::factory()->create()->category;

        foreach ([$withProvider, $withTemplate] as $category) {
            $this->actingAs($admin)->deleteJson(route('admin.categories.destroy', $category))
                ->assertConflict();

            $this->assertModelExists($category);
        }
    }

    public function test_admin_can_add_rename_and_delete_a_sub_category(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        $subCategoryId = $this->actingAs($admin)
            ->postJson(route('admin.categories.sub-categories.store', $category), ['name' => 'مشفى عيون'])
            ->assertCreated()
            ->assertJsonPath('data.category_id', $category->id)
            ->json('data.id');

        $this->actingAs($admin)->putJson(route('admin.sub-categories.update', $subCategoryId), ['name' => 'مشفى عيون تخصصي'])
            ->assertOk()
            ->assertJsonPath('data.name', 'مشفى عيون تخصصي');

        $this->actingAs($admin)->deleteJson(route('admin.sub-categories.destroy', $subCategoryId))
            ->assertNoContent();

        $this->assertDatabaseMissing('sub_categories', ['id' => $subCategoryId]);
    }

    public function test_sub_category_names_are_unique_within_their_category_only(): void
    {
        $admin = User::factory()->admin()->create();
        $existing = SubCategory::factory()->create(['name' => 'عام']);

        $this->actingAs($admin)
            ->postJson(route('admin.categories.sub-categories.store', $existing->category), ['name' => 'عام'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->actingAs($admin)
            ->postJson(route('admin.categories.sub-categories.store', Category::factory()->create()), ['name' => 'عام'])
            ->assertCreated();
    }

    public function test_sub_category_used_by_a_provider_or_template_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = ProviderProfile::factory()->create();
        $withProvider = SubCategory::factory()->for($profile->mainCategory)->create();
        $profile->subCategories()->attach($withProvider);
        $withTemplate = SubCategory::factory()->create();
        ServiceTemplate::factory()->for($withTemplate->category)->create(['sub_category_id' => $withTemplate->id]);

        foreach ([$withProvider, $withTemplate] as $subCategory) {
            $this->actingAs($admin)->deleteJson(route('admin.sub-categories.destroy', $subCategory))
                ->assertConflict();

            $this->assertModelExists($subCategory);
        }
    }

    public function test_non_admins_cannot_manage_categories(): void
    {
        $category = Category::factory()->create();

        foreach ([User::factory()->tourist()->create(), ProviderProfile::factory()->create()->user] as $user) {
            $this->actingAs($user)->postJson(route('admin.categories.store'), [
                'name' => 'جديد',
                'trip_types' => [['trip_type' => 'tourism', 'is_anchor' => false]],
            ])->assertForbidden();
            $this->actingAs($user)->deleteJson(route('admin.categories.destroy', $category))->assertForbidden();
            $this->actingAs($user)->postJson(route('admin.categories.sub-categories.store', $category), ['name' => 'فرعي'])
                ->assertForbidden();
        }

        $this->assertModelExists($category);
    }

    public function test_guest_cannot_manage_categories(): void
    {
        $this->deleteJson(route('admin.categories.destroy', Category::factory()->create()))->assertUnauthorized();
    }
}
