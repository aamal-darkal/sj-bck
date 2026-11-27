<?php

namespace Tests\Feature\Notifications;

use App\Models\Category;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Notifications\NewProviderRegistered;
use App\Notifications\ProviderAccountReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_admins_are_notified_when_a_provider_registers(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $blockedAdmin = User::factory()->admin()->create(['status' => 'blocked']);

        $this->postJson(route('auth.register.provider'), [
            'name' => 'خالد يوسف',
            'email' => 'hotel@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'business_name' => 'فندق الياسمين',
            'description' => 'فندق في وسط دمشق.',
            'main_category_id' => Category::factory()->create()->id,
        ])->assertCreated();

        Notification::assertSentTo($admin, NewProviderRegistered::class);
        Notification::assertNotSentTo($blockedAdmin, NewProviderRegistered::class);
    }

    public function test_provider_is_notified_of_the_review_result(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $profile = ProviderProfile::factory()->pending()->create();

        $this->actingAs($admin)->patchJson(route('admin.providers.review.update', $profile), [
            'account_status' => 'rejected',
            'review_note' => 'الوثائق غير مكتملة.',
        ])->assertOk();

        Notification::assertSentTo(
            $profile->user,
            ProviderAccountReviewed::class,
            fn (ProviderAccountReviewed $notification, array $channels): bool => $channels === ['database', 'mail']
                && $notification->toArray($profile->user)['review_note'] === 'الوثائق غير مكتملة.',
        );
    }

    public function test_review_notification_is_stored_and_listed_for_the_provider(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = ProviderProfile::factory()->pending()->create();

        $this->actingAs($admin)->patchJson(route('admin.providers.review.update', $profile), ['account_status' => 'approved']);

        $this->actingAs($profile->user)->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'provider.reviewed')
            ->assertJsonPath('data.0.details.account_status', 'approved')
            ->assertJsonPath('unread_count', 1);
    }

    public function test_user_can_mark_a_notification_as_read(): void
    {
        $user = User::factory()->provider()->create();
        $user->notify(new ProviderAccountReviewed(ProviderProfile::factory()->for($user)->create()));
        $notification = $user->notifications()->sole();

        $this->actingAs($user)->patchJson(route('notifications.read', $notification->id))
            ->assertOk()
            ->assertJsonPath('data.id', $notification->id);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_user_can_mark_all_notifications_as_read(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->notify(new NewProviderRegistered(ProviderProfile::factory()->pending()->create()));
        $admin->notify(new NewProviderRegistered(ProviderProfile::factory()->pending()->create()));

        $this->actingAs($admin)->postJson(route('notifications.read-all'))->assertNoContent();

        $this->assertSame(0, $admin->unreadNotifications()->count());
    }

    public function test_users_cannot_see_or_read_other_users_notifications(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->notify(new NewProviderRegistered(ProviderProfile::factory()->pending()->create()));
        $notification = $admin->notifications()->sole();
        $tourist = User::factory()->tourist()->create();

        $this->actingAs($tourist)->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($tourist)->patchJson(route('notifications.read', $notification->id))->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_in_app_notifications_are_stored_without_a_queue_worker_while_mail_is_queued(): void
    {
        config(['queue.default' => 'database']);
        $admin = User::factory()->admin()->create();

        $this->postJson(route('auth.register.provider'), [
            'name' => 'خالد يوسف',
            'email' => 'hotel@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'business_name' => 'فندق الياسمين',
            'description' => 'فندق في وسط دمشق.',
            'main_category_id' => Category::factory()->create()->id,
        ])->assertCreated();

        $profile = ProviderProfile::sole();
        $this->actingAs($admin)->patchJson(route('admin.providers.review.update', $profile), ['account_status' => 'approved'])
            ->assertOk();

        $this->assertSame('provider.registered', $admin->notifications()->sole()->type);
        $this->assertSame('provider.reviewed', $profile->user->notifications()->sole()->type);

        $queuedChannels = DB::table('jobs')->pluck('payload')
            ->map(fn (string $payload): array => unserialize(json_decode($payload, true)['data']['command'])->channels)
            ->flatten()
            ->all();

        $this->assertContains('mail', $queuedChannels);
        $this->assertNotContains('database', $queuedChannels);
    }

    public function test_guest_cannot_list_notifications(): void
    {
        $this->getJson(route('notifications.index'))->assertUnauthorized();
    }
}
