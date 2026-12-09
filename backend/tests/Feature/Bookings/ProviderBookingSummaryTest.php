<?php

namespace Tests\Feature\Bookings;

use App\Models\Booking;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ProviderBookingSummaryTest extends TestCase
{
    use RefreshDatabase;

    private ProviderProfile $hotel;

    private ProviderProfile $clinic;

    private string $defaultTimezone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultTimezone = date_default_timezone_get();
        $this->freezeSecond();
        $this->hotel = ProviderProfile::factory()->create();
        $this->clinic = ProviderProfile::factory()->create();
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->defaultTimezone);

        parent::tearDown();
    }

    private function bookingOf(ProviderProfile $provider, string $status, array $attributes = []): Booking
    {
        return Booking::factory()->withStatus($status)->create([
            'service_id' => Service::factory()->state(['provider_id' => $provider->id]),
            ...$attributes,
        ]);
    }

    private function summary(ProviderProfile $provider): array
    {
        return $this->actingAs($provider->user)->getJson(route('provider.bookings.summary'))->assertOk()->json('data');
    }

    public function test_only_an_approved_verified_provider_reaches_the_summary(): void
    {
        $this->getJson(route('provider.bookings.summary'))->assertUnauthorized();

        foreach ([User::factory()->tourist()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->getJson(route('provider.bookings.summary'))->assertForbidden();
        }

        $this->actingAs(ProviderProfile::factory()->pending()->create()->user)->getJson(route('provider.bookings.summary'))->assertForbidden();

        $unverified = ProviderProfile::factory()->create();
        $unverified->user->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($unverified->user)->getJson(route('provider.bookings.summary'))
            ->assertForbidden()
            ->assertJsonPath('reason', 'email_unverified');

        $this->actingAs($this->hotel->user)->getJson(route('provider.bookings.summary'))->assertOk();
    }

    public function test_a_provider_with_no_bookings_gets_zeros_in_a_fixed_order(): void
    {
        $response = $this->actingAs($this->hotel->user)->getJson(route('provider.bookings.summary'))->assertOk();

        $this->assertSame(['total', 'by_status', 'upcoming_confirmed', 'last_30_days', 'by_day'], array_keys($response->json('data')));
        $this->assertSame(
            ['sending' => 0, 'pending' => 0, 'confirmed' => 0, 'rejected' => 0, 'cancel_requested' => 0, 'cancelled' => 0, 'failed' => 0],
            $response->json('data.by_status'),
        );
        $this->assertSame(0, $response->json('data.total'));
    }

    public function test_the_counts_cover_only_the_providers_own_services(): void
    {
        $this->bookingOf($this->hotel, 'confirmed');
        $this->bookingOf($this->hotel, 'confirmed');
        $this->bookingOf($this->hotel, 'pending');
        $this->bookingOf($this->hotel, 'failed');
        $this->bookingOf($this->clinic, 'confirmed');
        $this->bookingOf($this->clinic, 'rejected');
        $this->bookingOf($this->clinic, 'rejected');

        $hotel = $this->summary($this->hotel);
        $clinic = $this->summary($this->clinic);

        $this->assertSame(4, $hotel['total']);
        $this->assertSame(['sending' => 0, 'pending' => 1, 'confirmed' => 2, 'rejected' => 0, 'cancel_requested' => 0, 'cancelled' => 0, 'failed' => 1], $hotel['by_status']);
        $this->assertSame(3, $clinic['total']);
        $this->assertSame(['sending' => 0, 'pending' => 0, 'confirmed' => 1, 'rejected' => 2, 'cancel_requested' => 0, 'cancelled' => 0, 'failed' => 0], $clinic['by_status']);
    }

    public function test_the_summary_shows_nothing_about_another_providers_bookings(): void
    {
        $this->bookingOf($this->clinic, 'confirmed');
        $this->bookingOf($this->clinic, 'pending');

        $this->assertSame(0, $this->summary($this->hotel)['total']);
        $this->assertSame(0, $this->summary($this->hotel)['upcoming_confirmed']);
        $this->assertSame(0, $this->summary($this->hotel)['last_30_days']);
    }

    public function test_upcoming_counts_confirmed_bookings_starting_today_or_later(): void
    {
        $today = now('UTC')->toDateString();
        $this->bookingOf($this->hotel, 'confirmed', ['start_date' => $today, 'end_date' => $today]);
        $this->bookingOf($this->hotel, 'confirmed', ['start_date' => now('UTC')->addDays(9)->toDateString(), 'end_date' => now('UTC')->addDays(10)->toDateString()]);
        $this->bookingOf($this->hotel, 'confirmed', ['start_date' => now('UTC')->subDay()->toDateString(), 'end_date' => $today]);
        $this->bookingOf($this->hotel, 'pending', ['start_date' => now('UTC')->addDays(3)->toDateString(), 'end_date' => now('UTC')->addDays(4)->toDateString()]);
        $this->bookingOf($this->hotel, 'cancelled', ['start_date' => now('UTC')->addDays(3)->toDateString(), 'end_date' => now('UTC')->addDays(4)->toDateString()]);

        $this->assertSame(2, $this->summary($this->hotel)['upcoming_confirmed']);
    }

    public function test_the_daily_counts_cover_every_day_and_add_up_to_the_last_30_days(): void
    {
        $this->freezeTime();
        $this->bookingOf($this->hotel, 'confirmed', ['created_at' => now()->subDays(29)]);
        $this->bookingOf($this->hotel, 'pending');
        $this->bookingOf($this->hotel, 'pending');
        $this->bookingOf($this->clinic, 'pending');

        $summary = $this->summary($this->hotel);
        $byDay = array_column($summary['by_day'], 'count', 'date');

        $this->assertCount(31, $byDay);
        $this->assertSame(now()->toDateString(), array_key_last($byDay));
        $this->assertSame(2, $byDay[now()->toDateString()]);
        $this->assertSame(1, $byDay[now()->subDays(29)->toDateString()]);
        $this->assertSame($summary['last_30_days'], array_sum($byDay));
    }

    public function test_the_last_30_days_follow_the_creation_time(): void
    {
        $this->bookingOf($this->hotel, 'confirmed', ['created_at' => now()->subDays(29)]);
        $this->bookingOf($this->hotel, 'rejected', ['created_at' => now()->subDays(31)]);
        $this->bookingOf($this->hotel, 'pending');

        $summary = $this->summary($this->hotel);

        $this->assertSame(2, $summary['last_30_days']);
        $this->assertSame(3, $summary['total']);
    }

    public function test_today_is_the_utc_date_at_the_edge_of_midnight(): void
    {
        $this->bookingOf($this->hotel, 'confirmed', ['start_date' => '2026-12-09', 'end_date' => '2026-12-09']);
        $this->bookingOf($this->hotel, 'confirmed', ['start_date' => '2026-12-10', 'end_date' => '2026-12-10']);

        Carbon::setTestNow(Carbon::parse('2026-12-09 23:59:59', 'UTC'));
        $this->assertSame(2, $this->summary($this->hotel)['upcoming_confirmed']);

        Carbon::setTestNow(Carbon::parse('2026-12-10 00:00:00', 'UTC'));
        $this->assertSame(1, $this->summary($this->hotel)['upcoming_confirmed']);

        Carbon::setTestNow(Carbon::parse('2026-12-10 23:59:59', 'UTC'));
        $this->assertSame(1, $this->summary($this->hotel)['upcoming_confirmed']);

        Carbon::setTestNow(Carbon::parse('2026-12-11 00:00:00', 'UTC'));
        $this->assertSame(0, $this->summary($this->hotel)['upcoming_confirmed']);
    }

    public function test_the_server_time_zone_does_not_move_the_day(): void
    {
        $this->bookingOf($this->hotel, 'confirmed', ['start_date' => '2026-12-09', 'end_date' => '2026-12-09']);
        $this->bookingOf($this->hotel, 'confirmed', ['start_date' => '2026-12-10', 'end_date' => '2026-12-10']);

        date_default_timezone_set('Asia/Damascus');
        Carbon::setTestNow(Carbon::parse('2026-12-09 22:30:00', 'UTC'));

        $this->assertSame('2026-12-10', today()->toDateString());
        $this->assertSame(2, $this->summary($this->hotel)['upcoming_confirmed']);

        date_default_timezone_set('Pacific/Honolulu');
        Carbon::setTestNow(Carbon::parse('2026-12-10 01:00:00', 'UTC'));

        $this->assertSame('2026-12-09', today()->toDateString());
        $this->assertSame(1, $this->summary($this->hotel)['upcoming_confirmed']);
    }
}
