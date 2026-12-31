<?php

namespace Tests\Feature\Places;

use App\Models\Governorate;
use App\Models\Interest;
use App\Models\PlaceImage;
use App\Models\PublicPlace;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPlacesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'governorate_id' => Governorate::factory()->create()->id,
            'name' => 'قلعة دمشق',
            'description' => 'قلعة أيوبية.',
            'latitude' => 33.511667,
            'longitude' => 36.301944,
            'is_always_open' => false,
            'hours' => [
                ['day_of_week' => 0, 'opens_at' => '09:00', 'closes_at' => '17:00'],
                ['day_of_week' => 1, 'opens_at' => '09:00', 'closes_at' => '17:00'],
            ],
            'estimated_duration_minutes' => 75,
            'activity_level' => 'active',
            'entry_price' => 3,
            'is_outdoor' => true,
            'is_active' => true,
            'interest_ids' => [],
            ...$overrides,
        ];
    }

    public function test_admin_creates_a_place_with_hours_and_interests(): void
    {
        $interest = Interest::factory()->create();

        $this->actingAs($this->admin)
            ->postJson(route('admin.places.store'), $this->payload(['interest_ids' => [$interest->id]]))
            ->assertCreated()
            ->assertJsonPath('data.name', 'قلعة دمشق')
            ->assertJsonPath('data.activity_level', 'active')
            ->assertJsonCount(2, 'data.working_hours')
            ->assertJsonPath('data.interests.0.id', $interest->id);
    }

    public function test_hours_are_required_unless_always_open_and_dropped_when_it_is(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('admin.places.store'), $this->payload(['hours' => []]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['hours' => 'حدد ساعات العمل أو اختر أن المكان مفتوح دائماً.']);

        $id = $this->actingAs($this->admin)
            ->postJson(route('admin.places.store'), $this->payload(['is_always_open' => true]))
            ->assertCreated()
            ->assertJsonPath('data.working_hours', [])
            ->json('data.id');

        $this->assertSame(0, PublicPlace::findOrFail($id)->workingHours()->count());
    }

    public function test_hours_follow_the_weekly_rules(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('admin.places.store'), $this->payload(['hours' => [
                ['day_of_week' => 2, 'opens_at' => '09:00', 'closes_at' => '13:00'],
                ['day_of_week' => 2, 'opens_at' => '12:00', 'closes_at' => '16:00'],
            ]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('hours.1.opens_at');
    }

    public function test_coordinates_must_be_inside_syria(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('admin.places.store'), $this->payload(['latitude' => 36.301944, 'longitude' => 33.511667]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('longitude');
    }

    public function test_place_names_are_unique_within_a_governorate(): void
    {
        $existing = PublicPlace::factory()->create(['name' => 'القلعة']);

        $this->actingAs($this->admin)
            ->postJson(route('admin.places.store'), $this->payload(['name' => 'القلعة', 'governorate_id' => $existing->governorate_id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->actingAs($this->admin)->postJson(route('admin.places.store'), $this->payload(['name' => 'القلعة']))->assertCreated();
    }

    public function test_admin_updates_a_place_and_replaces_its_hours(): void
    {
        $place = PublicPlace::factory()->create(['is_always_open' => false]);
        $place->workingHours()->create(['day_of_week' => 5, 'opens_at' => '10:00', 'closes_at' => '12:00']);

        $this->actingAs($this->admin)
            ->putJson(route('admin.places.update', $place), $this->payload([
                'governorate_id' => $place->governorate_id,
                'is_active' => false,
                'hours' => [['day_of_week' => 3, 'opens_at' => '08:00', 'closes_at' => '14:00']],
            ]))
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.working_hours.0.day_of_week', 3);

        $this->assertSame(1, $place->workingHours()->count());
    }

    public function test_admin_lists_active_and_inactive_places_with_filters(): void
    {
        PublicPlace::factory()->create(['name' => 'سوق']);
        PublicPlace::factory()->create(['name' => 'متحف مغلق', 'is_active' => false]);

        $this->actingAs($this->admin)->getJson(route('admin.places.index'))->assertOk()->assertJsonCount(2, 'data');
        $this->actingAs($this->admin)->getJson(route('admin.places.index', ['is_active' => 0]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'متحف مغلق');
    }

    public function test_unused_place_is_deleted_with_its_image_files(): void
    {
        $place = PublicPlace::factory()->create();
        Storage::disk('uploads')->put('places/p/1.jpg', 'image');
        PlaceImage::create(['place_id' => $place->id, 'path' => 'places/p/1.jpg', 'author' => 'فريق', 'license' => 'CC BY 4.0', 'source_url' => 'https://example.com/p.jpg', 'sort_order' => 0]);

        $this->actingAs($this->admin)->deleteJson(route('admin.places.destroy', $place))->assertNoContent();

        $this->assertModelMissing($place);
        Storage::disk('uploads')->assertMissing('places/p/1.jpg');
    }

    public function test_rated_place_cannot_be_deleted(): void
    {
        $place = PublicPlace::factory()->create();
        Rating::factory()->forPlace($place)->create();

        $this->actingAs($this->admin)->deleteJson(route('admin.places.destroy', $place))->assertConflict();

        $this->assertModelExists($place);
    }

    public function test_non_admins_cannot_manage_places(): void
    {
        $place = PublicPlace::factory()->create();
        $tourist = User::factory()->tourist()->create();

        $this->actingAs($tourist)->getJson(route('admin.places.index'))->assertForbidden();
        $this->actingAs($tourist)->deleteJson(route('admin.places.destroy', $place))->assertForbidden();
    }

    public function test_a_place_needs_one_of_the_activity_levels(): void
    {
        foreach ([null, 'none', 'extreme'] as $level) {
            $this->actingAs($this->admin)
                ->postJson(route('admin.places.store'), $this->payload(['activity_level' => $level]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('activity_level');
        }
    }
}
