<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\GroupTrip;
use App\Models\PublicPlace;
use App\Models\Rating;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoActivitySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_fixed_accounts_exist_with_their_role_and_password(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['admin' => 'admin', 'tourist' => 'tourist', 'integrated' => 'provider', 'pending' => 'provider'] as $key => $role) {
            $user = User::where('email', $key.'@smartjourney.test')->sole();

            $this->assertSame($role, $user->role);
            $this->assertTrue(Hash::check('password', $user->password));
        }
    }

    public function test_bookings_cover_every_status_on_integrated_services(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(
            ['cancel_requested' => 3, 'cancelled' => 3, 'confirmed' => 9, 'failed' => 3, 'pending' => 6, 'rejected' => 3, 'sending' => 3],
            Booking::pluck('status')->countBy()->sortKeys()->all(),
        );
        $this->assertSame(0, Booking::whereDoesntHave('service.bookingConfig')->count());
        $this->assertSame(2, Booking::whereNotNull('group_trip_id')->count());
    }

    public function test_booking_dates_and_history_are_consistent(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (Booking::with(['statusHistory', 'service.periods', 'service.fieldValues.field'])->get() as $booking) {
            $history = $booking->statusHistory->sortBy('id')->values();

            $this->assertTrue($booking->end_date->gte($booking->start_date));
            $this->assertTrue($booking->created_at->lt($booking->start_date));
            $this->assertGreaterThan(0, (float) $booking->quoted_price);
            $this->assertNull($history->first()->from_status);
            $this->assertSame($booking->status, $history->last()->to_status);
            $this->assertTrue($history->last()->created_at->lte(now()));
            $this->assertSame(in_array($booking->status, ['sending', 'failed'], true), $booking->external_reference === null);

            foreach ($history->skip(1) as $index => $entry) {
                $this->assertSame($history[$index - 1]->to_status, $entry->from_status);
            }

            $cancelRequest = $history->firstWhere('to_status', 'cancel_requested');

            if ($cancelRequest !== null) {
                $this->assertTrue($cancelRequest->created_at->copy()->addDays(7)->lte($booking->start_date));
            }

            $slotDays = $booking->service->periods->whereNull('start_date')->pluck('day_of_week');

            if ($slotDays->isNotEmpty()) {
                $this->assertContains(($booking->start_date->dayOfWeek + 1) % 7, $slotDays->all());
            }
        }
    }

    public function test_group_trip_status_matches_registrations_and_dates(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (GroupTrip::with('registrations')->get() as $trip) {
            $persons = (int) $trip->registrations->where('status', 'registered')->sum('persons');

            match ($trip->status) {
                'full' => $this->assertSame($trip->capacity, $persons),
                'open' => $this->assertTrue($persons < $trip->capacity && $trip->start_date->isFuture()),
                'closed' => $this->assertTrue($persons <= $trip->capacity && $trip->start_date->isPast()),
            };
        }

        $this->assertSame(['closed' => 2, 'full' => 2, 'open' => 2], GroupTrip::pluck('status')->countBy()->sortKeys()->all());
    }

    public function test_ratings_are_unique_per_item_and_averages_match(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ratings = Rating::all();

        $this->assertCount($ratings->count(), $ratings->unique(fn (Rating $rating): string => "{$rating->user_id}-{$rating->place_id}-{$rating->service_id}"));

        $place = PublicPlace::has('ratings')->with('ratings')->firstOrFail();
        $average = $place->ratings->sum('stars') / $place->ratings->count();

        $this->assertSame(number_format($average, 2), $place->avg_rating);
        $this->assertSame($place->ratings->count(), $place->ratings_count);
        $this->assertSame(Rating::count(), (int) PublicPlace::sum('ratings_count') + (int) Service::sum('ratings_count'));
    }

    public function test_handled_complaints_have_an_admin_and_a_note(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(['open' => 6, 'rejected' => 4, 'resolved' => 5], Complaint::pluck('status')->countBy()->sortKeys()->all());
        $this->assertSame(0, Complaint::where('status', '!=', 'open')->where(fn ($query) => $query->whereNull('handled_by')->orWhereNull('admin_note'))->count());
        $this->assertSame(0, Complaint::where('status', 'open')->whereNotNull('handled_by')->count());
        $this->assertSame(0, Complaint::whereHas('service', fn ($query) => $query->whereColumn('services.provider_id', '!=', 'complaints.provider_id'))->count());
    }

    public function test_production_seeding_skips_demo_data(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();

        $this->assertDatabaseCount('public_places', 48);
        $this->assertDatabaseCount('place_images', 139);
        $this->assertDatabaseCount('users', 0);
    }
}
