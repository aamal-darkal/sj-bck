<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\ComplaintReason;
use App\Models\Governorate;
use App\Models\Interest;
use App\Models\SubCategory;
use App\Models\TransportMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_list_categories_with_trip_types_and_sub_categories(): void
    {
        $category = Category::factory()->create(['name' => 'مشفى']);
        $category->tripTypes()->create(['trip_type' => 'medical', 'is_anchor' => true]);
        SubCategory::factory()->for($category)->create(['name' => 'مشفى عيون']);

        $this->getJson(route('catalog.categories.index'))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'مشفى')
            ->assertJsonPath('data.0.trip_types', [['trip_type' => 'medical', 'is_anchor' => true]])
            ->assertJsonPath('data.0.sub_categories.0.name', 'مشفى عيون');
    }

    public function test_only_active_interests_are_listed(): void
    {
        Interest::factory()->create(['short_name' => 'تاريخ', 'is_active' => true]);
        Interest::factory()->create(['short_name' => 'غوص', 'is_active' => false]);

        $this->getJson(route('catalog.interests.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.short_name', 'تاريخ');
    }

    public function test_guest_can_list_transport_modes_governorates_and_complaint_reasons(): void
    {
        TransportMode::create(['name' => 'سيارة خاصة', 'price_per_km' => 0.25]);
        Governorate::factory()->create(['name' => 'دمشق']);
        ComplaintReason::factory()->create(['label' => 'خدمة سيئة']);

        $this->getJson(route('catalog.transport-modes.index'))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'سيارة خاصة')
            ->assertJsonPath('data.0.price_per_km', '0.25');

        $this->getJson(route('catalog.governorates.index'))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'دمشق');

        $this->getJson(route('catalog.complaint-reasons.index'))
            ->assertOk()
            ->assertJsonPath('data.0.label', 'خدمة سيئة');
    }
}
