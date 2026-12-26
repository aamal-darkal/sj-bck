<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\GroupTrip;
use App\Models\GroupTripRegistration;
use App\Models\Plan;
use App\Models\ProviderProfile;
use App\Models\PublicPlace;
use App\Models\Rating;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StatisticsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();
        $this->admin = User::factory()->admin()->create();
    }

    private function bookingOf(string $status, int $daysOld): Booking
    {
        return Booking::factory()->withStatus($status)->create(['created_at' => now()->subDays($daysOld), 'updated_at' => now()]);
    }

    public function test_only_a_verified_admin_reaches_the_statistics(): void
    {
        $this->getJson(route('admin.statistics.index'))->assertUnauthorized();

        foreach ([User::factory()->tourist()->create(), ProviderProfile::factory()->create()->user] as $user) {
            $this->actingAs($user)->getJson(route('admin.statistics.index'))->assertForbidden();
        }

        $this->actingAs(User::factory()->admin()->unverified()->create())->getJson(route('admin.statistics.index'))
            ->assertForbidden()
            ->assertJsonPath('reason', 'email_unverified');

        $this->actingAs($this->admin)->getJson(route('admin.statistics.index'))->assertOk();
    }

    public function test_an_empty_system_has_every_figure_at_zero_in_a_fixed_order(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('admin.statistics.index'))->assertOk();

        $this->assertSame(['days', 'users', 'providers', 'services', 'places', 'plans', 'bookings', 'complaints', 'ratings', 'group_trips'], array_keys($response->json('data')));
        $this->assertSame(['sending', 'pending', 'confirmed', 'rejected', 'cancel_requested', 'cancelled', 'failed'], array_keys($response->json('data.bookings.by_status')));
        $this->assertSame(['tourists' => 0, 'providers' => 0, 'admins' => 1, 'blocked' => 0], $response->json('data.users'));
        $this->assertSame(['visible' => 0, 'hidden' => 0], $response->json('data.services'));
        $this->assertSame(0, $response->json('data.bookings.recent.total'));
        $this->assertSame(['late' => 0, 'rejected' => 0, 'failed' => 0, 'cancel_failed' => 0], $response->json('data.bookings.attention'));
    }

    private function statistics(): array
    {
        return $this->actingAs($this->admin)->getJson(route('admin.statistics.index'))->assertOk()->json('data');
    }

    public function test_it_counts_users_and_providers(): void
    {
        User::factory()->tourist()->count(2)->create();
        User::factory()->tourist()->create(['status' => 'blocked']);
        ProviderProfile::factory()->create();
        ProviderProfile::factory()->pending()->count(2)->create();
        ProviderProfile::factory()->rejected()->create();

        $data = $this->statistics();

        $this->assertSame(['tourists' => 3, 'providers' => 4, 'admins' => 1, 'blocked' => 1], $data['users']);
        $this->assertSame(['pending' => 2, 'approved' => 1, 'rejected' => 1], $data['providers']);
    }

    public function test_it_counts_visible_and_hidden_services(): void
    {
        Service::factory()->count(2)->create(['is_visible' => true]);
        Service::factory()->create(['is_visible' => false]);

        $this->assertSame(['visible' => 2, 'hidden' => 1], $this->statistics()['services']);
    }

    public function test_it_counts_places_and_plans(): void
    {
        PublicPlace::factory()->count(2)->create(['is_active' => true]);
        PublicPlace::factory()->create(['is_active' => false]);
        Plan::factory()->count(2)->create(['trip_type' => 'tourism']);
        Plan::factory()->create(['trip_type' => 'medical']);

        $data = $this->statistics();

        $this->assertSame(['active' => 2, 'inactive' => 1], $data['places']);
        $this->assertSame(['tourism' => 2, 'medical' => 1, 'educational' => 0], $data['plans']);
    }

    public function test_it_counts_open_complaints_and_hidden_rating_comments(): void
    {
        Complaint::factory()->count(2)->create();
        Complaint::factory()->resolvedBy($this->admin)->create();
        Rating::factory()->create(['hidden_at' => now(), 'hidden_by' => $this->admin->id]);
        Rating::factory()->create();

        $data = $this->statistics();

        $this->assertSame(['open' => 2], $data['complaints']);
        $this->assertSame(['hidden_comments' => 1], $data['ratings']);
    }

    public function test_it_counts_group_trips_by_shown_status_and_registered_persons(): void
    {
        $open = GroupTrip::factory()->create(['capacity' => 10]);
        GroupTripRegistration::factory()->for($open, 'trip')->create(['persons' => 3]);
        GroupTripRegistration::factory()->for($open, 'trip')->cancelled()->create(['persons' => 5]);
        $full = GroupTrip::factory()->create(['capacity' => 2]);
        GroupTripRegistration::factory()->for($full, 'trip')->create(['persons' => 2]);
        GroupTrip::factory()->create(['status' => 'closed']);
        GroupTrip::factory()->create(['cancelled_at' => now(), 'cancellation_reason' => 'ظروف طارئة']);

        $this->assertSame(['open' => 1, 'full' => 1, 'closed' => 1, 'cancelled' => 1, 'registered_persons' => 5], $this->statistics()['group_trips']);
    }

    public function test_the_days_filter_changes_only_the_recent_booking_numbers(): void
    {
        $this->bookingOf('pending', 2);
        $this->bookingOf('confirmed', 20);
        $this->bookingOf('confirmed', 60);
        $this->bookingOf('rejected', 100);
        User::factory()->tourist()->create();

        $seven = $this->actingAs($this->admin)->getJson(route('admin.statistics.index', ['days' => 7]))->assertOk();
        $thirty = $this->actingAs($this->admin)->getJson(route('admin.statistics.index'));
        $ninety = $this->actingAs($this->admin)->getJson(route('admin.statistics.index', ['days' => 90]));

        $this->assertSame([7, 1], [$seven->json('data.days'), $seven->json('data.bookings.recent.total')]);
        $this->assertSame([30, 2], [$thirty->json('data.days'), $thirty->json('data.bookings.recent.total')]);
        $this->assertSame([90, 3], [$ninety->json('data.days'), $ninety->json('data.bookings.recent.total')]);
        $this->assertSame(1, $seven->json('data.bookings.recent.by_status.pending'));
        $this->assertSame(2, $ninety->json('data.bookings.recent.by_status.confirmed'));

        foreach ([$seven, $thirty, $ninety] as $response) {
            $this->assertSame(4, array_sum($response->json('data.bookings.by_status')));
            $this->assertSame($seven->json('data.users'), $response->json('data.users'));
            $this->assertSame($seven->json('data.group_trips'), $response->json('data.group_trips'));
        }
    }

    public function test_the_attention_counts_match_the_follow_up_list(): void
    {
        $this->bookingOf('pending', 2);
        $this->bookingOf('sending', 3);
        $this->bookingOf('pending', 0);
        $this->bookingOf('rejected', 100);
        $this->bookingOf('failed', 1);

        $counts = $this->actingAs($this->admin)->getJson(route('admin.statistics.index'))->json('data.bookings.attention');
        $list = $this->actingAs($this->admin)->getJson(route('admin.bookings.attention'));

        $this->assertSame(['late' => 2, 'rejected' => 1, 'failed' => 1, 'cancel_failed' => 0], $counts);
        $this->assertSame($counts, $list->json('counts'));
        $this->assertSame(4, $list->json('meta.total'));
    }

    public function test_the_range_is_validated(): void
    {
        foreach ([0, 1, 14, 365, 'abc'] as $days) {
            $this->actingAs($this->admin)->getJson(route('admin.statistics.index', ['days' => $days]))->assertUnprocessable();
        }
    }

    public function test_the_dashboard_uses_a_small_fixed_number_of_queries(): void
    {
        $this->bookingOf('pending', 2);
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($this->admin)->getJson(route('admin.statistics.index'))->assertOk();

        $this->assertLessThanOrEqual(24, count(DB::getQueryLog()));
    }

    public function test_the_daily_counts_follow_the_chosen_range(): void
    {
        $this->freezeTime();
        $this->bookingOf('confirmed', 0);
        $this->bookingOf('rejected', 3);
        $this->bookingOf('pending', 20);
        $this->actingAs(User::factory()->admin()->create());

        foreach ([7 => 2, 30 => 3] as $days => $total) {
            $byDay = $this->getJson(route('admin.statistics.index', ['days' => $days]))->assertOk()->json('data.bookings.recent.by_day');

            $this->assertCount($days + 1, $byDay);
            $this->assertSame($total, array_sum(array_column($byDay, 'count')));
            $this->assertSame(['date' => now()->toDateString(), 'count' => 1], end($byDay));
        }
    }
}
