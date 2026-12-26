<?php

namespace Tests\Feature\Providers;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\Interest;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\ServiceTemplate;
use App\Models\SubCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicProvidersTest extends TestCase
{
    use RefreshDatabase;

    private function provider(array $attributes = [], array $service = []): ProviderProfile
    {
        $provider = ProviderProfile::factory()->create($attributes);
        $this->service($provider, $service);

        return $provider;
    }

    private function service(ProviderProfile $provider, array $attributes = []): Service
    {
        $service = Service::factory()->for($provider, 'provider')->for(ServiceTemplate::factory()->for($provider->mainCategory), 'template')->create();
        $service->forceFill($attributes)->save();

        return $service;
    }

    /**
     * @return array<int, int>
     */
    private function ids(array $query = []): array
    {
        return collect($this->getJson(route('providers.index', $query))->assertOk()->json('data'))->pluck('id')->sort()->values()->all();
    }

    public function test_only_approved_active_providers_with_a_visible_service_are_listed_and_opened(): void
    {
        $shown = $this->provider();
        $blocked = $this->provider();
        $blocked->user->forceFill(['status' => 'blocked'])->save();
        $hidden = [$this->provider(['account_status' => 'pending']), $blocked, $this->provider(service: ['is_visible' => false]), ProviderProfile::factory()->create()];

        $this->assertSame([$shown->id], $this->ids());
        $this->getJson(route('providers.show', $shown->id))->assertOk();

        foreach ($hidden as $provider) {
            $this->getJson(route('providers.show', $provider->id))->assertNotFound();
        }
    }

    public function test_a_card_joins_the_ratings_of_the_visible_services_and_the_best_rated_comes_first(): void
    {
        $governorate = Governorate::factory()->create();
        $good = $this->provider(['business_name' => 'أ', 'governorate_id' => $governorate->id], ['avg_rating' => 5, 'ratings_count' => 1]);
        $this->service($good, ['avg_rating' => 4, 'ratings_count' => 3]);
        $this->service($good, ['avg_rating' => 1, 'ratings_count' => 9, 'is_visible' => false]);
        $unrated = $this->provider(['business_name' => 'ب']);

        $this->getJson(route('providers.index'))->assertOk()
            ->assertJsonPath('data.0.id', $good->id)
            ->assertJsonPath('data.0.avg_rating', '4.25')
            ->assertJsonPath('data.0.ratings_count', 4)
            ->assertJsonPath('data.0.services_count', 2)
            ->assertJsonPath('data.0.category_name', $good->mainCategory->name)
            ->assertJsonPath('data.0.governorate_name', $governorate->name)
            ->assertJsonMissingPath('data.0.services')
            ->assertJsonMissingPath('data.0.details')
            ->assertJsonPath('data.1.id', $unrated->id)
            ->assertJsonPath('data.1.avg_rating', null);
    }

    public function test_providers_are_filtered_by_category_sub_category_trip_type_and_interest(): void
    {
        $category = Category::factory()->create();
        $category->tripTypes()->create(['trip_type' => 'medical', 'is_anchor' => true]);
        $subCategory = SubCategory::factory()->for($category)->create();
        $interest = Interest::factory()->create();
        $clinic = $this->provider(['main_category_id' => $category->id]);
        $clinic->subCategories()->attach($subCategory);
        $clinic->services->first()->interests()->attach($interest);
        $other = $this->provider();
        $other->interests()->attach($interest);

        $this->assertSame([$clinic->id], $this->ids(['category_id' => $category->id]));
        $this->assertSame([$clinic->id], $this->ids(['sub_category_id' => $subCategory->id]));
        $this->assertSame([$clinic->id], $this->ids(['trip_types' => ['medical']]));
        $this->assertSame([], $this->ids(['trip_types' => ['tourism']]));
        $this->assertSame([$clinic->id, $other->id], $this->ids(['interest_id' => $interest->id]));
        $this->getJson(route('providers.index', ['trip_types' => ['other']]))->assertUnprocessable();
    }

    public function test_the_governorate_finds_branches_and_the_search_finds_service_names(): void
    {
        [$damascus, $aleppo] = Governorate::factory()->count(2)->create();
        $chain = $this->provider(['business_name' => 'مطعم ليوان', 'governorate_id' => $damascus->id], ['name' => 'فطور', 'governorate_id' => $damascus->id]);
        $this->service($chain, ['name' => 'كبة', 'governorate_id' => $aleppo->id]);
        $hotel = $this->provider(['business_name' => 'فندق', 'governorate_id' => $aleppo->id], ['name' => 'غرفة']);

        $this->assertSame([$chain->id], $this->ids(['governorate_id' => $damascus->id]));
        $this->assertSame([$chain->id, $hotel->id], $this->ids(['governorate_id' => $aleppo->id]));
        $this->assertSame([$chain->id], $this->ids(['search' => 'كبة']));
        $this->assertSame([$chain->id], $this->ids(['search' => 'ليوان']));
    }

    public function test_a_provider_opens_with_its_visible_services_and_public_details_only(): void
    {
        $provider = $this->provider(service: ['name' => 'غرفة']);
        $this->service($provider, ['name' => 'مخفية', 'is_visible' => false]);
        $provider->contacts()->createMany([
            ['type' => 'phone', 'value' => '+963 11 123 4567', 'is_primary' => true, 'is_public' => true],
            ['type' => 'whatsapp', 'value' => '+963 944 000 000', 'is_public' => false],
        ]);

        $response = $this->getJson(route('providers.show', $provider->id))->assertOk()
            ->assertJsonCount(1, 'data.services')
            ->assertJsonPath('data.services.0.name', 'غرفة')
            ->assertJsonCount(1, 'data.details.contacts')
            ->assertJsonMissingPath('data.account_status')
            ->assertJsonMissingPath('data.review_note');

        $this->assertStringNotContainsString($provider->user->email, $response->getContent());
    }
}
