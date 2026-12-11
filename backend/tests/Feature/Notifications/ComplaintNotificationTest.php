<?php

namespace Tests\Feature\Notifications;

use App\Models\Complaint;
use App\Models\ComplaintReason;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\User;
use App\Notifications\ComplaintHandled;
use App\Notifications\NewComplaintFiled;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ComplaintNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_admins_are_notified_of_a_new_complaint(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $blockedAdmin = User::factory()->admin()->create(['status' => 'blocked']);
        $service = Service::factory()->create();

        $this->actingAs(User::factory()->tourist()->create())->postJson(route('complaints.store'), [
            'service_id' => $service->id,
            'reason_id' => ComplaintReason::factory()->create()->id,
            'text' => 'لم يلتزم المزوّد بالموعد.',
        ])->assertCreated();

        Notification::assertSentToTimes($admin, NewComplaintFiled::class, 1);
        Notification::assertNotSentTo($blockedAdmin, NewComplaintFiled::class);
        Notification::assertNotSentTo($service->provider->user, NewComplaintFiled::class);
    }

    public function test_a_refused_complaint_notifies_nobody(): void
    {
        Notification::fake();
        User::factory()->admin()->create();

        $this->actingAs(User::factory()->tourist()->create())->postJson(route('complaints.store'), [
            'service_id' => Service::factory()->create(['is_visible' => false])->id,
            'reason_id' => ComplaintReason::factory()->create()->id,
            'text' => 'نص الشكوى.',
        ])->assertNotFound();

        Notification::assertNothingSent();
    }

    public function test_the_tourist_is_notified_once_when_the_complaint_is_closed(): void
    {
        Notification::fake();
        $complaint = Complaint::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patchJson(route('admin.complaints.update', $complaint), ['status' => 'rejected', 'admin_note' => 'لا يوجد دليل.'])
            ->assertOk();
        $this->actingAs($admin)->patchJson(route('admin.complaints.update', $complaint), ['status' => 'resolved'])
            ->assertConflict();

        Notification::assertSentToTimes($complaint->user, ComplaintHandled::class, 1);
        Notification::assertSentTo(
            $complaint->user,
            ComplaintHandled::class,
            fn (ComplaintHandled $notification): bool => $notification->toArray($complaint->user)['status'] === 'rejected'
                && $notification->toArray($complaint->user)['admin_note'] === 'لا يوجد دليل.',
        );
    }

    public function test_a_complaint_about_a_provider_names_the_provider(): void
    {
        $provider = ProviderProfile::factory()->create(['business_name' => 'مكتب الشام']);
        $complaint = Complaint::factory()->aboutProvider($provider)->create();
        $admin = User::factory()->admin()->create();

        app(NotificationService::class)->notifyAdminsOfComplaint($complaint);
        $complaint->update(['status' => 'resolved']);
        app(NotificationService::class)->notifyTouristOfComplaint($complaint);

        $this->assertSame('شكوى جديدة عن المزوّد «مكتب الشام».', $admin->notifications()->sole()->data['message']);
        $this->assertNull($admin->notifications()->sole()->data['service_name']);
        $this->assertSame('تمت معالجة شكواك عن المزوّد «مكتب الشام».', $complaint->user->notifications()->sole()->data['message']);
    }

    public function test_the_in_app_notification_is_stored_right_away(): void
    {
        $complaint = Complaint::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patchJson(route('admin.complaints.update', $complaint), ['status' => 'resolved', 'admin_note' => 'تمت المعالجة.'])
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $complaint->user_id,
            'type' => 'complaint.handled',
        ]);
    }
}
