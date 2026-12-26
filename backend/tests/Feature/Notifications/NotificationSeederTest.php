<?php

namespace Tests\Feature\Notifications;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\NotificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_notifications_match_the_seeded_activity(): void
    {
        $this->freezeTime();
        Mail::fake();
        Queue::fake();

        $this->seed(DatabaseSeeder::class);

        foreach (Booking::with(['user', 'service.provider.user'])->where('status', 'pending')->get() as $booking) {
            $tourist = $booking->user->notifications()->where('type', 'booking.status_changed')->where('data->booking_id', $booking->id)->sole();
            $provider = $booking->service->provider->user->notifications()->where('type', 'booking.received')->where('data->booking_id', $booking->id)->sole();

            $this->assertSame('pending', $tourist->data['status']);
            $this->assertStringContainsString($booking->service->name, $tourist->data['message']);
            $this->assertStringContainsString($booking->external_reference, $provider->data['message']);
        }

        $admin = User::where('is_main_admin', true)->sole();

        $this->assertSame(Booking::where('status', 'failed')->count(), $admin->notifications()->where('type', 'booking.failed')->count());
        $this->assertSame(Complaint::count(), $admin->notifications()->where('type', 'complaint.filed')->count());
        $this->assertSame(Complaint::where('status', '!=', 'open')->count(), DatabaseNotification::where('type', 'complaint.handled')->count());
        $this->assertSame(3, $admin->unreadNotifications()->count());
        $this->assertSame(0, DatabaseNotification::where('created_at', '>', now())->orWhere('read_at', '>', now())->count());
        Mail::assertNothingOutgoing();
        Queue::assertNothingPushed();
    }

    public function test_seeding_again_adds_nothing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $count = DatabaseNotification::count();

        $this->seed(NotificationSeeder::class);

        $this->assertGreaterThan(0, $count);
        $this->assertDatabaseCount('notifications', $count);
    }
}
