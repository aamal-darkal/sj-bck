<?php

namespace Tests\Feature\Notifications;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Notifications\ComplaintHandled;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRemovalNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_removing_an_admin_drops_only_their_admin_notifications(): void
    {
        $this->freezeTime();
        $main = User::factory()->mainAdmin()->create();
        $removed = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        $notifications = app(NotificationService::class);

        $notifications->notifyAdminsOfNewProvider(ProviderProfile::factory()->pending()->create());
        $notifications->notifyAdminsOfComplaint(Complaint::factory()->create());
        $notifications->notifyAdminsOfFailedBooking(Booking::factory()->create());
        $notifications->notifyAdminsOfFailedProviderCancellation(Booking::factory()->create());
        $removed->notify(new ComplaintHandled(Complaint::factory()->for($removed)->create(['status' => 'resolved'])));

        $this->assertSame(['booking.cancellation_failed', 'booking.failed', 'complaint.filed', 'complaint.handled', 'provider.registered'], $this->types($removed));

        $this->actingAs($main)->patchJson(route('admin.users.role.update', $removed), ['role' => 'tourist'])->assertOk();

        $this->assertSame(['complaint.handled'], $this->types($removed));
        $this->assertSame(['booking.cancellation_failed', 'booking.failed', 'complaint.filed', 'provider.registered'], $this->types($otherAdmin));
        $this->assertSame(['booking.cancellation_failed', 'booking.failed', 'complaint.filed', 'provider.registered'], $this->types($main));

        $this->actingAs($removed->fresh())->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_promoting_a_tourist_keeps_their_notifications(): void
    {
        $main = User::factory()->mainAdmin()->create();
        $tourist = User::factory()->tourist()->create();
        $tourist->notify(new ComplaintHandled(Complaint::factory()->for($tourist)->create(['status' => 'resolved'])));

        $this->actingAs($main)->patchJson(route('admin.users.role.update', $tourist), ['role' => 'admin'])->assertOk();

        $this->assertSame(['complaint.handled'], $this->types($tourist));
    }

    /**
     * @return list<string>
     */
    private function types(User $user): array
    {
        return $user->notifications()->reorder('type')->pluck('type')->all();
    }
}
