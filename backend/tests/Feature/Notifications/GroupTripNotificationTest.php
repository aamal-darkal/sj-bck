<?php

namespace Tests\Feature\Notifications;

use App\Models\Category;
use App\Models\GroupTrip;
use App\Models\GroupTripRegistration;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Notifications\GroupTripCancelled;
use App\Notifications\GroupTripRegistrationChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class GroupTripNotificationTest extends TestCase
{
    use RefreshDatabase;

    private ProviderProfile $office;

    private GroupTrip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->office = ProviderProfile::factory()->create([
            'main_category_id' => Category::factory()->create(['offers_group_trips' => true]),
        ]);
        $this->trip = GroupTrip::factory()->create(['provider_id' => $this->office->id, 'title' => 'رحلة بصرى', 'capacity' => 20]);
    }

    public function test_the_office_is_told_in_app_only_when_a_tourist_registers_or_cancels(): void
    {
        $tourist = User::factory()->tourist()->create(['name' => 'ليلى']);

        $this->actingAs($tourist)->putJson(route('group-trips.my-registration.update', $this->trip), ['persons' => 2])->assertCreated();
        $this->actingAs($tourist)->putJson(route('group-trips.my-registration.update', $this->trip), ['persons' => 3])->assertOk();

        Notification::assertSentToTimes($this->office->user, GroupTripRegistrationChanged::class, 1);
        Notification::assertSentTo($this->office->user, GroupTripRegistrationChanged::class, function (GroupTripRegistrationChanged $notification) use ($tourist): bool {
            return $notification->via($this->office->user) === ['database']
                && $notification->event === 'registered'
                && str_contains($notification->toArray($this->office->user)['message'], $tourist->name);
        });

        $this->actingAs($tourist)->deleteJson(route('group-trips.my-registration.destroy', $this->trip))->assertOk();

        Notification::assertSentToTimes($this->office->user, GroupTripRegistrationChanged::class, 2);
        Notification::assertSentTo($this->office->user, GroupTripRegistrationChanged::class, fn (GroupTripRegistrationChanged $notification): bool => $notification->event === 'cancelled');
        Notification::assertNotSentTo($tourist, GroupTripRegistrationChanged::class);
    }

    public function test_a_refused_registration_notifies_nobody(): void
    {
        $this->trip->update(['status' => 'closed']);

        $this->actingAs(User::factory()->tourist()->create())
            ->putJson(route('group-trips.my-registration.update', $this->trip), ['persons' => 1])->assertConflict();

        Notification::assertNothingSent();
    }

    public function test_cancelling_a_trip_tells_each_registered_tourist_by_app_and_email(): void
    {
        $registered = GroupTripRegistration::factory()->create(['trip_id' => $this->trip->id]);
        $alsoRegistered = GroupTripRegistration::factory()->create(['trip_id' => $this->trip->id]);
        $left = GroupTripRegistration::factory()->cancelled()->create(['trip_id' => $this->trip->id]);

        $this->actingAs($this->office->user)
            ->postJson(route('provider.group-trips.cancel', $this->trip), ['reason' => 'ظروف أمنية'])->assertOk();

        Notification::assertSentToTimes($registered->user, GroupTripCancelled::class, 1);
        Notification::assertSentToTimes($alsoRegistered->user, GroupTripCancelled::class, 1);
        Notification::assertNotSentTo($left->user, GroupTripCancelled::class);
        Notification::assertSentTo($registered->user, GroupTripCancelled::class, function (GroupTripCancelled $notification) use ($registered): bool {
            return $notification->via($registered->user) === ['database', 'mail']
                && str_contains($notification->toArray($registered->user)['message'], 'ظروف أمنية')
                && str_ends_with($notification->toMail($registered->user)->actionUrl, '/my-group-trips');
        });
    }

    public function test_closing_or_editing_a_trip_notifies_nobody(): void
    {
        GroupTripRegistration::factory()->create(['trip_id' => $this->trip->id]);

        $this->actingAs($this->office->user)
            ->patchJson(route('provider.group-trips.status.update', $this->trip), ['status' => 'closed'])->assertOk();
        $this->actingAs($this->office->user)->putJson(route('provider.group-trips.update', $this->trip), [
            'title' => 'عنوان جديد',
            'program' => 'برنامج',
            'start_date' => $this->trip->start_date->toDateString(),
            'end_date' => $this->trip->end_date->toDateString(),
            'price' => 10,
            'capacity' => 30,
        ])->assertOk();

        Notification::assertNothingSent();
    }
}
