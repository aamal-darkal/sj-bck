<?php

namespace Tests\Feature;

use App\Models\Governorate;
use App\Models\ServiceTemplate;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    private const EXPECTED_COUNTS = [
        'governorates' => 14,
        'interests' => 15,
        'categories' => 12,
        'category_trip_types' => 18,
        'sub_categories' => 34,
        'service_templates' => 18,
        'template_fields' => 91,
        'transport_modes' => 4,
        'complaint_reasons' => 6,
        'public_places' => 48,
        'place_images' => 139,
        'users' => 62,
        'provider_profiles' => 40,
        'services' => 101,
        'group_trips' => 6,
        'bookings' => 30,
        'ratings' => 315,
        'complaints' => 15,
    ];

    public function test_seeding_loads_every_data_file(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertTableCounts();
    }

    public function test_seeding_links_templates_to_their_category_sub_category_and_ordered_fields(): void
    {
        $this->seed(DatabaseSeeder::class);

        $template = ServiceTemplate::where('name', 'عملية تصحيح نظر بالليزر')->sole();

        $this->assertSame('مشفى', $template->category->name);
        $this->assertSame('مشفى عيون', $template->subCategory->name);
        $this->assertSame(
            ['technique', 'both_eyes', 'followup_visits', 'recovery_days'],
            $template->fields->pluck('field_key')->all(),
        );
        $this->assertSame(['LASIK', 'Femto-LASIK', 'PRK', 'SMILE'], $template->fields->first()->options);
        $this->assertTrue($template->category->tripTypes->sole()->is_anchor);
    }

    public function test_seeding_twice_does_not_duplicate_rows(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->seed(DatabaseSeeder::class);

        $this->assertTableCounts();
    }

    public function test_seeding_again_keeps_edited_values(): void
    {
        $this->seed(DatabaseSeeder::class);
        $governorate = Governorate::where('name', 'دمشق')->sole();
        $governorate->update(['latitude' => 1.5]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame('1.5000000', $governorate->refresh()->latitude);
    }

    private function assertTableCounts(): void
    {
        foreach (self::EXPECTED_COUNTS as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
    }
}
