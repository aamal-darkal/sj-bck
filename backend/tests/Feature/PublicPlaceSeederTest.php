<?php

namespace Tests\Feature;

use App\Enums\ActivityLevel;
use App\Models\ProviderProfile;
use App\Models\PublicPlace;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPlaceSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_place_has_one_to_four_interests(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, PublicPlace::doesntHave('interests')->count());
        $this->assertSame(0, PublicPlace::has('interests', '>', 4)->count());
    }

    public function test_all_coordinates_are_inside_syria(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach ([PublicPlace::class, ProviderProfile::class] as $model) {
            $this->assertSame(0, $model::whereNotBetween('latitude', [32.3, 37.3])
                ->orWhereNotBetween('longitude', [35.7, 42.4])
                ->count());
        }
    }

    public function test_museums_close_on_tuesday_where_saturday_is_day_zero(): void
    {
        $this->seed(DatabaseSeeder::class);

        $museum = PublicPlace::where('name', 'المتحف الوطني بدمشق')->sole();

        $this->assertSame([0, 1, 2, 4, 5, 6], $museum->workingHours->pluck('day_of_week')->sort()->values()->all());
    }

    public function test_places_have_hours_unless_always_open(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, PublicPlace::where('is_always_open', false)->doesntHave('workingHours')->count());
        $this->assertSame(0, PublicPlace::where('is_always_open', true)->has('workingHours')->count());
    }

    public function test_seeding_again_fills_a_missing_activity_level_and_keeps_a_chosen_one(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(0, PublicPlace::whereNull('activity_level')->count());

        [$missing, $chosen] = PublicPlace::where('activity_level', 'calm')->orderBy('id')->take(2)->get();
        $missing->update(['activity_level' => null]);
        $chosen->update(['activity_level' => 'active']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(ActivityLevel::Calm, $missing->refresh()->activity_level);
        $this->assertSame(ActivityLevel::Active, $chosen->refresh()->activity_level);
    }
}
