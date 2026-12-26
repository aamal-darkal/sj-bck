<?php

namespace Tests\Feature\ProviderProfile;

use App\Models\Governorate;
use App\Models\Interest;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\ServiceTemplate;
use App\Models\SubCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileDetailsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'business_name' => 'فندق الياسمين',
            'description' => 'فندق تراثي في دمشق القديمة.',
            'latitude' => 33.5112,
            'longitude' => 36.3069,
            'sub_category_ids' => [],
            'interest_ids' => [],
            ...$overrides,
        ];
    }

    public function test_provider_sees_their_full_profile(): void
    {
        $profile = ProviderProfile::factory()->create();
        $profile->contacts()->create(['type' => 'phone', 'value' => '+963 11 123 4567', 'is_primary' => true, 'is_public' => true]);
        $profile->workingHours()->create(['day_of_week' => 1, 'opens_at' => '09:00', 'closes_at' => '17:00']);

        $this->actingAs($profile->user)->getJson(route('provider.profile.show'))
            ->assertOk()
            ->assertJsonPath('data.main_category_name', $profile->mainCategory->name)
            ->assertJsonPath('data.main_image_url', null)
            ->assertJsonPath('data.contacts.0.type', 'phone')
            ->assertJsonPath('data.working_hours.0.opens_at', '09:00')
            ->assertJsonPath('data.images', []);
    }

    public function test_provider_updates_details_sub_categories_and_interests(): void
    {
        $profile = ProviderProfile::factory()->create();
        $subCategory = SubCategory::factory()->for($profile->mainCategory)->create();
        $interest = Interest::factory()->create();

        $this->actingAs($profile->user)
            ->putJson(route('provider.profile.update'), $this->payload([
                'sub_category_ids' => [$subCategory->id],
                'interest_ids' => [$interest->id],
            ]))
            ->assertOk()
            ->assertJsonPath('data.business_name', 'فندق الياسمين')
            ->assertJsonPath('data.sub_category_ids', [$subCategory->id])
            ->assertJsonPath('data.interest_ids', [$interest->id]);

        $this->assertSame('33.5112000', $profile->fresh()->latitude);
    }

    public function test_main_category_cannot_change_and_sub_categories_must_belong_to_it(): void
    {
        $profile = ProviderProfile::factory()->create();
        $categoryId = $profile->main_category_id;

        $this->actingAs($profile->user)
            ->putJson(route('provider.profile.update'), $this->payload([
                'main_category_id' => ServiceTemplate::factory()->create()->category_id,
                'sub_category_ids' => [SubCategory::factory()->create()->id],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sub_category_ids.0');

        $this->actingAs($profile->user)
            ->putJson(route('provider.profile.update'), $this->payload(['main_category_id' => 999]))
            ->assertOk();

        $this->assertSame($categoryId, $profile->fresh()->main_category_id);
    }

    public function test_location_needs_both_coordinates_and_inactive_interests_are_rejected(): void
    {
        $profile = ProviderProfile::factory()->create();

        $this->actingAs($profile->user)
            ->putJson(route('provider.profile.update'), $this->payload([
                'longitude' => null,
                'interest_ids' => [Interest::factory()->create(['is_active' => false])->id],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['longitude', 'interest_ids.0']);

        $this->actingAs($profile->user)
            ->putJson(route('provider.profile.update'), $this->payload(['latitude' => null, 'longitude' => null]))
            ->assertOk()
            ->assertJsonPath('data.latitude', null);
    }

    public function test_sub_category_used_by_the_providers_services_cannot_be_removed(): void
    {
        $profile = ProviderProfile::factory()->create();
        $used = SubCategory::factory()->for($profile->mainCategory)->create(['name' => 'جناح تراثي']);
        $unused = SubCategory::factory()->for($profile->mainCategory)->create();
        $profile->subCategories()->attach([$used->id, $unused->id]);
        $template = ServiceTemplate::factory()->for($profile->mainCategory)->create(['sub_category_id' => $used->id]);
        Service::factory()->for($template, 'template')->for($profile, 'provider')->create();

        $this->actingAs($profile->user)
            ->putJson(route('provider.profile.update'), $this->payload(['sub_category_ids' => [$unused->id]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sub_category_ids' => 'لا يمكن إزالة تصنيفات فرعية تستخدمها خدماتك: جناح تراثي']);

        $this->actingAs($profile->user)
            ->putJson(route('provider.profile.update'), $this->payload(['sub_category_ids' => [$used->id]]))
            ->assertOk()
            ->assertJsonPath('data.sub_category_ids', [$used->id]);
    }

    public function test_pending_providers_edit_but_rejected_providers_only_view(): void
    {
        $pending = ProviderProfile::factory()->pending()->create();
        $rejected = ProviderProfile::factory()->rejected()->create();

        $this->actingAs($pending->user)->putJson(route('provider.profile.update'), $this->payload())->assertOk();

        $this->actingAs($rejected->user)->getJson(route('provider.profile.show'))->assertOk();
        $this->actingAs($rejected->user)->putJson(route('provider.profile.update'), $this->payload())
            ->assertForbidden()
            ->assertJsonPath('message', 'لا يمكن تعديل ملف مزود مرفوض.');
    }

    public function test_other_roles_cannot_use_the_provider_profile(): void
    {
        $this->actingAs(User::factory()->tourist()->create())->getJson(route('provider.profile.show'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->putJson(route('provider.profile.update'), $this->payload())->assertForbidden();
    }

    public function test_the_governorate_fills_only_services_that_have_none(): void
    {
        [$damascus, $aleppo] = Governorate::factory()->count(2)->create();
        $profile = ProviderProfile::factory()->create();
        $template = ServiceTemplate::factory()->for($profile->mainCategory)->create();
        $unset = Service::factory()->for($profile, 'provider')->for($template, 'template')->create();
        $branch = Service::factory()->for($profile, 'provider')->for($template, 'template')->create(['governorate_id' => $aleppo->id]);

        $this->actingAs($profile->user)
            ->putJson(route('provider.profile.update'), $this->payload(['governorate_id' => $damascus->id]))
            ->assertOk()->assertJsonPath('data.governorate_id', $damascus->id);

        $this->assertSame($damascus->id, $unset->fresh()->governorate_id);
        $this->assertSame($aleppo->id, $branch->fresh()->governorate_id);
    }

    public function test_the_provider_may_move_all_their_services_to_the_new_governorate(): void
    {
        [$damascus, $aleppo, $homs] = Governorate::factory()->count(3)->create();
        $profile = ProviderProfile::factory()->create(['governorate_id' => $damascus->id]);
        $template = ServiceTemplate::factory()->for($profile->mainCategory)->create();
        $services = collect([$damascus, $aleppo])->map(fn (Governorate $governorate) => Service::factory()->for($profile, 'provider')->for($template, 'template')->create(['governorate_id' => $governorate->id]));
        $other = Service::factory()->create(['governorate_id' => $damascus->id]);
        $this->actingAs($profile->user);

        $this->putJson(route('provider.profile.update'), $this->payload(['governorate_id' => $homs->id, 'apply_governorate_to_services' => true]))->assertOk();

        $services->each(fn (Service $service) => $this->assertSame($homs->id, $service->fresh()->governorate_id));
        $this->assertSame($damascus->id, $other->fresh()->governorate_id);

        $this->putJson(route('provider.profile.update'), $this->payload(['governorate_id' => null, 'apply_governorate_to_services' => true]))
            ->assertUnprocessable()->assertJsonValidationErrors('governorate_id');
    }
}
