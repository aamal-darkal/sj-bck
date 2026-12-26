<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlanSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_test_tourist_gets_sound_plans_of_every_trip_type(): void
    {
        $this->freezeTime();
        Http::fake();

        $this->seed(DatabaseSeeder::class);

        $tourist = User::where('email', 'tourist@smartjourney.test')->sole();
        $plans = Plan::with(['items', 'commitments'])->get();

        $this->assertSame([$tourist->id], $plans->pluck('user_id')->unique()->values()->all());
        $this->assertSame(['educational' => 1, 'medical' => 1, 'tourism' => 3], $plans->countBy('trip_type')->sortKeys()->all());
        $this->assertSame(1, $plans->where('start_date', '<', today())->count());

        foreach ($plans as $plan) {
            $this->assertGreaterThan(0, (float) $plan->cost_max);
            $this->assertSame([], array_diff(array_column($plan->cost_summary['warnings'], 'code'), ['approximate_distance']), $plan->title);
            $this->assertLessThanOrEqual($plan->duration_days, $plan->items->map->lastDay()->max());

            if ($plan->allowsAnchor()) {
                $this->assertTrue($plan->commitments->contains('source', 'service'), $plan->title);
            }

            foreach ($plan->items->where('item_type', '!=', 'stay') as $item) {
                $this->assertNull($plan->overlappingCommitment($item->day_no, substr($item->start_time, 0, 5), substr($item->end_time, 0, 5)), $plan->title);
            }
        }

        Http::assertNothingSent();
    }

    public function test_seeding_again_adds_nothing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(PlanSeeder::class);

        $this->assertDatabaseCount('plans', 5);
    }
}
