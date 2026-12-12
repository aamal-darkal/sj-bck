<?php

namespace Tests\Feature\Bookings;

use App\Jobs\CancelAbandonedBookingAtProvider;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingCancellationFailedForAdmins;
use App\Notifications\BookingStatusChanged;
use App\Services\Booking\BookingService;
use App\Services\Booking\ProviderBookingClient;
use App\Services\Booking\ProviderCallFailed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AbandonedBookingCancellationTest extends TestCase
{
    use BookingTestHelpers;
    use RefreshDatabase;

    private User $tourist;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime();
        Notification::fake();
        $this->tourist = $this->tourist();
        $this->admin = User::factory()->admin()->create();
    }

    private bool $providerDown = false;

    /**
     * The tourist cancels while the booking is being sent, and the provider accepts the request anyway.
     * The provider's cancel endpoint answers while $providerDown is false.
     */
    private function sentAfterCancelling(): Booking
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/cancel')) {
                return $this->providerDown ? throw new ConnectionException('Connection refused') : Http::response(['reference' => 'VBP-9', 'status' => 'cancelled']);
            }

            return Http::response(['reference' => 'VBP-9', 'status' => 'pending']);
        });
        $booking = $this->booking('sending');
        $answer = app(ProviderBookingClient::class)->create($booking);
        $booking->recordStatus('cancelled', 'tourist');

        app(BookingService::class)->markSent($booking, $answer);

        return $booking->fresh();
    }

    private function runJob(Booking $booking): void
    {
        $job = (new CancelAbandonedBookingAtProvider($booking))->withFakeQueueInteractions();
        app()->call([$job, 'handle']);
    }

    private function failAllAttempts(Booking $booking): void
    {
        (new CancelAbandonedBookingAtProvider($booking))->failed(new ProviderCallFailed('Could not reach the provider.'));
    }

    public function test_the_provider_cancellation_is_retried_like_the_other_booking_calls(): void
    {
        $job = new CancelAbandonedBookingAtProvider($this->booking('cancelled'));

        $this->assertSame(4, $job->tries);
        $this->assertSame([30, 120, 600], $job->backoff());
    }

    public function test_a_successful_provider_cancellation_leaves_the_booking_cancelled_and_unflagged(): void
    {
        $booking = $this->sentAfterCancelling();

        $this->assertSame('cancelled', $booking->status);
        $this->assertNotNull($this->sentTo('/bookings/VBP-9/cancel'));
        $this->assertNull($booking->cancel_failed_at);
        $this->assertNull($booking->last_error);
        $this->assertNull($booking->attentionKind());
        Notification::assertNotSentTo($this->admin, BookingCancellationFailedForAdmins::class);
    }

    public function test_a_failing_attempt_is_retried_and_changes_nothing_until_every_attempt_failed(): void
    {
        Queue::fake();
        $this->providerDown = true;
        $booking = $this->sentAfterCancelling();
        Queue::assertPushed(CancelAbandonedBookingAtProvider::class, fn (CancelAbandonedBookingAtProvider $job) => $job->booking->is($booking));

        try {
            $this->runJob($booking);
            $this->fail('The attempt should throw so the queue retries it.');
        } catch (ProviderCallFailed $exception) {
            $this->assertTrue($exception->retryable);
        }

        $booking->refresh();
        $this->assertSame('cancelled', $booking->status);
        $this->assertNull($booking->cancel_failed_at);
        Notification::assertNothingSent();
    }

    public function test_when_every_attempt_fails_the_booking_stays_cancelled_and_the_admins_are_told_once(): void
    {
        Queue::fake();
        $this->providerDown = true;
        $blockedAdmin = User::factory()->admin()->create(['status' => 'blocked']);
        $booking = $this->sentAfterCancelling();

        $this->failAllAttempts($booking);

        $booking->refresh();
        $this->assertSame('cancelled', $booking->status);
        $this->assertEquals(now()->startOfSecond(), $booking->cancel_failed_at);
        $this->assertSame('The provider cancellation failed: Could not reach the provider.', $booking->last_error);
        $this->assertEquals(now()->addHour()->startOfSecond(), $booking->next_poll_at);
        $this->assertSame('cancel_failed', $booking->attentionKind());
        Notification::assertSentToTimes($this->admin, BookingCancellationFailedForAdmins::class, 1);
        Notification::assertNotSentTo($blockedAdmin, BookingCancellationFailedForAdmins::class);
        Notification::assertNotSentTo($this->tourist, BookingStatusChanged::class);

        $this->failAllAttempts($booking);

        Notification::assertSentToTimes($this->admin, BookingCancellationFailedForAdmins::class, 1);
    }

    public function test_the_admin_follow_up_shows_the_flagged_booking_with_its_reason_and_last_error_until_it_succeeds(): void
    {
        Queue::fake();
        $this->providerDown = true;
        $booking = $this->sentAfterCancelling();
        $this->failAllAttempts($booking);

        $this->actingAs($this->admin)->getJson(route('admin.bookings.attention'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $booking->id)
            ->assertJsonPath('data.0.kind', 'cancel_failed')
            ->assertJsonPath('data.0.status', 'cancelled')
            ->assertJsonPath('data.0.last_error', 'The provider cancellation failed: Could not reach the provider.')
            ->assertJsonPath('counts.cancel_failed', 1);
        $this->actingAs($this->admin)->getJson(route('admin.bookings.attention', ['kind' => 'cancel_failed']))->assertJsonCount(1, 'data');
        $this->actingAs($this->admin)->getJson(route('admin.bookings.attention', ['kind' => 'failed']))->assertJsonCount(0, 'data');
        $this->actingAs($this->tourist)->getJson(route('bookings.show', $booking))
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonMissingPath('data.last_error');

        $this->providerDown = false;
        $this->runJob($booking->fresh());

        $booking->refresh();
        $this->assertSame('cancelled', $booking->status);
        $this->assertNull($booking->cancel_failed_at);
        $this->assertNull($booking->last_error);
        $this->assertNull($booking->next_poll_at);
        $this->actingAs($this->admin)->getJson(route('admin.bookings.attention'))
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('counts.cancel_failed', 0);
    }

    public function test_the_poll_command_asks_again_only_when_a_flagged_retry_is_due(): void
    {
        Queue::fake();
        $due = $this->booking('cancelled', ['cancel_failed_at' => now()->subHours(2), 'next_poll_at' => now()->subMinute()]);
        $this->booking('cancelled', ['cancel_failed_at' => now()->subHour(), 'next_poll_at' => now()->addMinutes(30)]);
        $this->booking('cancelled', ['cancel_failed_at' => now()->subHour(), 'next_poll_at' => null]);
        $this->booking('cancelled', ['next_poll_at' => now()->subMinute()]);

        $this->artisan('bookings:poll')->assertSuccessful();

        Queue::assertPushed(CancelAbandonedBookingAtProvider::class, 1);
        Queue::assertPushed(CancelAbandonedBookingAtProvider::class, fn (CancelAbandonedBookingAtProvider $job) => $job->booking->is($due));
    }

    public function test_the_retries_stop_once_the_booking_has_ended(): void
    {
        $booking = $this->booking('cancelled', ['start_date' => today()->subDays(3), 'end_date' => today()->subDay()]);

        $this->failAllAttempts($booking);

        $booking->refresh();
        $this->assertNotNull($booking->cancel_failed_at);
        $this->assertNull($booking->next_poll_at);
        $this->assertSame('cancel_failed', $booking->attentionKind());
    }

    public function test_the_job_does_nothing_for_a_booking_that_is_not_cancelled_or_has_no_provider_reference(): void
    {
        Http::fake();

        $this->runJob($this->booking('confirmed'));
        $this->runJob($this->booking('cancelled', ['external_reference' => null]));

        Http::assertNothingSent();
    }
}
