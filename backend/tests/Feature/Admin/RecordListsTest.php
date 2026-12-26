<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\GroupTrip;
use App\Models\GroupTripRegistration;
use App\Models\Plan;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecordListsTest extends TestCase
{
    use RefreshDatabase;

    private const LISTS = ['admin.bookings.index', 'admin.plans.index', 'admin.services.index', 'admin.group-trips.index'];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();
        $this->admin = User::factory()->admin()->create();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<int>
     */
    private function ids(string $route, array $filters = []): array
    {
        return $this->actingAs($this->admin)->getJson(route($route, $filters))->assertOk()->json('data.*.id');
    }

    public function test_only_an_admin_reaches_the_lists(): void
    {
        foreach (self::LISTS as $list) {
            $this->getJson(route($list))->assertUnauthorized();
        }

        foreach ([User::factory()->tourist()->create(), ProviderProfile::factory()->create()->user] as $user) {
            foreach (self::LISTS as $list) {
                $this->actingAs($user)->getJson(route($list))->assertForbidden();
            }
        }

        foreach (self::LISTS as $list) {
            $this->actingAs($this->admin)->getJson(route($list))->assertOk()->assertJsonPath('meta.total', 0);
        }
    }

    public function test_bookings_are_listed_newest_first_and_filtered_by_status_and_days(): void
    {
        $old = Booking::factory()->withStatus('confirmed')->create(['created_at' => now()->subDays(40)]);
        $recent = Booking::factory()->withStatus('confirmed')->create(['created_at' => now()->subDays(3)]);
        $cancelled = Booking::factory()->withStatus('cancelled')->create(['created_at' => now()->subDay()]);

        $this->assertSame([$cancelled->id, $recent->id, $old->id], $this->ids('admin.bookings.index'));
        $this->assertSame([$recent->id, $old->id], $this->ids('admin.bookings.index', ['status' => 'confirmed']));
        $this->assertSame([$cancelled->id, $recent->id], $this->ids('admin.bookings.index', ['days' => 30]));
        $this->actingAs($this->admin)->getJson(route('admin.bookings.index', ['status' => 'unknown']))->assertUnprocessable();
    }

    public function test_plans_are_filtered_by_trip_type_and_hide_their_contents(): void
    {
        $owner = User::factory()->tourist()->create(['name' => 'سارة الأحمد', 'email' => 'sara@example.com']);
        $medical = Plan::factory()->for($owner)->create(['trip_type' => 'medical', 'title' => 'علاج القلب', 'budget' => 500]);
        $tourism = Plan::factory()->for($owner)->create(['trip_type' => 'tourism']);

        $this->assertSame([$tourism->id, $medical->id], $this->ids('admin.plans.index'));

        $row = $this->actingAs($this->admin)->getJson(route('admin.plans.index', ['trip_type' => 'medical']))->assertOk()->json('data.0');

        $this->assertSame($medical->id, $row['id']);
        $this->assertSame(['name' => 'سارة الأحمد', 'email' => 'sara@example.com'], $row['owner']);
        $this->assertSame(0, $row['items_count']);
        $this->assertArrayNotHasKey('title', $row);
        $this->assertArrayNotHasKey('budget', $row);
    }

    public function test_services_are_filtered_by_visibility(): void
    {
        $visible = Service::factory()->create(['is_visible' => true]);
        $hidden = Service::factory()->create(['is_visible' => false]);

        $this->assertSame([$hidden->id, $visible->id], $this->ids('admin.services.index'));
        $this->assertSame([$visible->id], $this->ids('admin.services.index', ['is_visible' => 1]));
        $this->assertSame([$hidden->id], $this->ids('admin.services.index', ['is_visible' => 0]));
    }

    public function test_group_trips_are_filtered_by_their_shown_status(): void
    {
        $open = GroupTrip::factory()->create(['capacity' => 10]);
        $full = GroupTrip::factory()->create(['capacity' => 2]);
        GroupTripRegistration::factory()->for($full, 'trip')->create(['persons' => 2]);
        $closed = GroupTrip::factory()->create(['status' => 'closed']);
        $cancelled = GroupTrip::factory()->create(['cancelled_at' => now(), 'cancellation_reason' => 'ظروف طارئة']);

        $this->assertCount(4, $this->ids('admin.group-trips.index'));

        foreach (['open' => $open, 'full' => $full, 'closed' => $closed, 'cancelled' => $cancelled] as $status => $trip) {
            $this->assertSame([$trip->id], $this->ids('admin.group-trips.index', ['status' => $status]));
        }
    }
}
