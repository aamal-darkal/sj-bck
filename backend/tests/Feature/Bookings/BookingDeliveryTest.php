<?php

namespace Tests\Feature\Bookings;

use App\Jobs\CancelBookingAtProvider;
use App\Jobs\PollBookingStatus;
use App\Jobs\SendBookingToProvider;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingFailedForAdmins;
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

class BookingDeliveryTest extends TestCase
{
    use BookingTestHelpers;
    use RefreshDatabase;

    private User $tourist;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->tourist = $this->tourist();
    }

    private function send(Booking $booking): SendBookingToProvider
    {
        $job = (new SendBookingToProvider($booking))->withFakeQueueInteractions();
        app()->call([$job, 'handle']);

        return $job;
    }

    private function poll(Booking $booking): void
    {
        app()->call([new PollBookingStatus($booking), 'handle']);
    }

    private function sendAndExpectRetry(Booking $booking): void
    {
        try {
            $this->send($booking);
            $this->fail('The attempt should throw so the queue retries it.');
        } catch (ProviderCallFailed $exception) {
            $this->assertTrue($exception->retryable);
        }
    }

    public function test_calls_to_the_provider_get_a_first_attempt_and_three_retries_after_30_seconds_2_and_10_minutes(): void
    {
        $booking = $this->booking('sending');

        foreach ([new SendBookingToProvider($booking), new PollBookingStatus($booking), new CancelBookingAtProvider($booking)] as $job) {
            $this->assertSame(4, $job->tries, $job::class);
            $this->assertSame([30, 120, 600], $job->backoff(), $job::class);
        }
    }

    public function test_an_attempt_that_cannot_reach_the_provider_is_retried_and_the_fourth_failure_marks_it_failed(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection refused'));
        $booking = $this->booking('sending', ['attempt_count' => 0]);

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->sendAndExpectRetry($booking);
        }

        $booking->refresh();
        $this->assertSame('sending', $booking->status);
        $this->assertSame(4, $booking->attempt_count);
        $this->assertStringContainsString('Connection refused', $booking->last_error);

        (new SendBookingToProvider($booking))->failed(new ProviderCallFailed('Could not reach the provider: Connection refused'));

        $this->assertSame('failed', $booking->fresh()->status);
        $this->assertSame('failed', $booking->statusHistory()->latest('id')->value('to_status'));
        Notification::assertSentTo($this->tourist, BookingStatusChanged::class, fn (BookingStatusChanged $notification) => $notification->booking->status === 'failed');
    }

    public function test_active_admins_are_notified_when_a_booking_fails_for_good(): void
    {
        $admin = User::factory()->admin()->create();
        $blockedAdmin = User::factory()->admin()->create(['status' => 'blocked']);
        $booking = $this->booking('sending');

        (new SendBookingToProvider($booking))->failed(new ProviderCallFailed('Could not reach the provider.'));

        Notification::assertSentToTimes($admin, BookingFailedForAdmins::class, 1);
        Notification::assertNotSentTo($blockedAdmin, BookingFailedForAdmins::class);
        Notification::assertNotSentTo($this->tourist, BookingFailedForAdmins::class);
    }

    public function test_admins_are_not_notified_while_a_booking_is_only_retried(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection refused'));
        User::factory()->admin()->create();
        $booking = $this->booking('sending', ['attempt_count' => 0]);

        $this->sendAndExpectRetry($booking);

        Notification::assertNothingSentTo(User::query()->where('role', 'admin')->first());
    }

    public function test_a_server_error_or_a_malformed_answer_is_retried(): void
    {
        $booking = $this->booking('sending', ['attempt_count' => 0]);

        Http::fake(['vbp.test/*' => Http::response(['message' => 'down'], 503)]);
        $this->sendAndExpectRetry($booking);

        Http::fake(['vbp.test/*' => Http::response(['status' => 'pending'])]);
        $this->sendAndExpectRetry($booking);

        Http::fake(['vbp.test/*' => Http::response(['reference' => 'VBP-1', 'status' => 'maybe'])]);
        $this->sendAndExpectRetry($booking);

        $this->assertSame('sending', $booking->fresh()->status);
    }

    public function test_an_answer_that_will_not_change_on_retry_fails_at_once(): void
    {
        Http::fake(['vbp.test/*' => Http::response(['message' => 'Invalid token.'], 401)]);
        $booking = $this->booking('sending', ['attempt_count' => 0]);

        SendBookingToProvider::dispatch($booking);

        $this->assertSame('failed', $booking->fresh()->status);
        $this->assertSame(1, $booking->fresh()->attempt_count);
    }

    public function test_an_attempt_that_reached_the_provider_but_timed_out_is_retried_with_the_same_key(): void
    {
        $providerBookings = [];
        $attempt = 0;
        Http::fake(function (Request $request) use (&$providerBookings, &$attempt) {
            $attempt++;
            $key = $request->header('Idempotency-Key')[0];
            $providerBookings[$key] ??= 'VBP-'.count($providerBookings) + 1;

            if ($attempt === 1) {
                throw new ConnectionException('Operation timed out after 10000 milliseconds');
            }

            return Http::response(['reference' => $providerBookings[$key], 'status' => 'pending']);
        });
        $booking = $this->booking('sending', ['attempt_count' => 0]);

        $this->sendAndExpectRetry($booking);
        $this->assertSame('sending', $booking->fresh()->status);

        $this->send($booking);

        $booking->refresh();
        $keys = Http::recorded()->map(fn (array $call) => $call[0]->header('Idempotency-Key')[0])->unique()->values();
        $this->assertSame([$booking->idempotency_key], $keys->all());
        $this->assertCount(1, $providerBookings, 'the provider holds a single booking');
        $this->assertSame('VBP-1', $booking->external_reference);
        $this->assertSame('pending', $booking->status);
        $this->assertSame(2, $booking->attempt_count);
        $this->assertNull($booking->last_error);
    }

    public function test_a_booking_cancelled_while_it_was_being_sent_is_cancelled_at_the_provider_too(): void
    {
        Http::fake([
            'vbp.test/*/cancel' => Http::response(['reference' => 'VBP-9', 'status' => 'cancelled']),
            'vbp.test/*' => Http::response(['reference' => 'VBP-9', 'status' => 'pending']),
        ]);
        $booking = $this->booking('sending');
        $answer = app(ProviderBookingClient::class)->create($booking);
        $booking->recordStatus('cancelled', 'tourist');

        app(BookingService::class)->markSent($booking, $answer);

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('VBP-9', $booking->fresh()->external_reference);
        $this->assertNotNull($this->sentTo('/bookings/VBP-9/cancel'));
    }

    public function test_the_poll_command_queues_only_due_bookings_waiting_on_the_provider(): void
    {
        Queue::fake();
        $due = $this->booking('pending', ['next_poll_at' => now()->subMinute()]);
        $cancelling = $this->booking('cancel_requested', ['next_poll_at' => now()]);
        $this->booking('pending', ['next_poll_at' => now()->addMinutes(3)]);
        $this->booking('confirmed', ['next_poll_at' => now()->subMinute()]);
        $this->booking('sending', ['next_poll_at' => now()->subMinute()]);

        $this->artisan('bookings:poll')->assertSuccessful();

        Queue::assertPushed(PollBookingStatus::class, 2);
        Queue::assertPushed(PollBookingStatus::class, fn (PollBookingStatus $job) => $job->booking->is($due));
        Queue::assertPushed(PollBookingStatus::class, fn (PollBookingStatus $job) => $job->booking->is($cancelling));
    }

    public function test_polling_runs_every_five_minutes_in_the_first_hour_then_hourly_and_stops_at_a_final_status(): void
    {
        $this->freezeTime();

        $this->providerAnswers('pending');
        $fresh = $this->booking('pending', ['created_at' => now()->subMinutes(20)]);
        $old = $this->booking('pending', ['created_at' => now()->subHours(2)]);

        $this->poll($fresh);
        $this->poll($old);

        $this->assertEquals(now()->addMinutes(5)->startOfSecond(), $fresh->fresh()->next_poll_at);
        $this->assertEquals(now()->addHour()->startOfSecond(), $old->fresh()->next_poll_at);
        $this->assertSame(0, $fresh->statusHistory()->count(), 'an unchanged status adds no history');

        $this->providerAnswers('confirmed');
        $this->poll($fresh);

        $fresh->refresh();
        $this->assertSame('confirmed', $fresh->status);
        $this->assertNull($fresh->next_poll_at);
        $this->assertSame('provider_poll', $fresh->statusHistory()->value('source'));
        $this->assertSame(['reference' => 'VBP-123', 'status' => 'confirmed'], $fresh->statusHistory()->value('raw_response'));
        Notification::assertSentTo($this->tourist, BookingStatusChanged::class);
    }

    public function test_polling_stops_for_a_booking_still_not_final_after_its_end_date(): void
    {
        Queue::fake();
        $ended = $this->booking('pending', ['start_date' => today()->subDays(3), 'end_date' => today()->subDay(), 'next_poll_at' => now()->subMinute()]);
        $lastDay = $this->booking('cancel_requested', ['start_date' => today()->subDay(), 'end_date' => today(), 'next_poll_at' => now()->subMinute()]);

        $this->artisan('bookings:poll')->assertSuccessful();

        Queue::assertPushed(PollBookingStatus::class, 1);
        Queue::assertPushed(PollBookingStatus::class, fn (PollBookingStatus $job) => $job->booking->is($lastDay));
        $ended->refresh();
        $this->assertSame('pending', $ended->status);
        $this->assertNull($ended->next_poll_at);
        $this->assertSame(Booking::POLLING_STOPPED_NOTE, $ended->last_error);

        $this->actingAs($this->tourist)->getJson(route('bookings.show', $ended))
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.polling_stopped', true);
        $this->actingAs($this->tourist)->getJson(route('bookings.show', $lastDay))->assertJsonPath('data.polling_stopped', false);
    }

    public function test_a_queued_check_for_an_ended_booking_stops_without_calling_the_provider(): void
    {
        Http::fake();
        $booking = $this->booking('pending', ['start_date' => today()->subDays(3), 'end_date' => today()->subDay()]);

        $this->poll($booking);

        Http::assertNothingSent();
        $this->assertNull($booking->fresh()->next_poll_at);
        $this->assertSame(Booking::POLLING_STOPPED_NOTE, $booking->fresh()->last_error);
    }

    public function test_an_answer_that_is_still_pending_on_the_last_day_keeps_polling_and_after_it_stops(): void
    {
        $this->freezeTime();

        $this->providerAnswers('pending');
        $booking = $this->booking('pending', ['start_date' => today(), 'end_date' => today(), 'created_at' => now()->subHours(2)]);

        $this->poll($booking);
        $this->assertEquals(now()->addHour()->startOfSecond(), $booking->fresh()->next_poll_at);

        $this->travel(1)->days();
        $this->poll($booking);
        $this->assertNull($booking->fresh()->next_poll_at);
        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_failed_status_checks_keep_the_status_and_polling_continues(): void
    {
        $this->freezeTime();

        $booking = $this->booking('pending', ['created_at' => now()->subHours(3), 'next_poll_at' => now()->subMinute()]);

        (new PollBookingStatus($booking))->failed(new ProviderCallFailed('The provider answered HTTP 503.'));

        $booking->refresh();
        $this->assertSame('pending', $booking->status);
        $this->assertSame('The provider answered HTTP 503.', $booking->last_error);
        $this->assertEquals(now()->addHour()->startOfSecond(), $booking->next_poll_at);
        Notification::assertNothingSent();
    }

    public function test_a_cancellation_is_kept_open_until_the_provider_reports_it(): void
    {
        $this->providerAnswers('confirmed');
        $booking = $this->booking('cancel_requested');

        $this->poll($booking);
        $this->assertSame('cancel_requested', $booking->fresh()->status);

        $this->providerAnswers('cancelled');
        $this->poll($booking);
        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_a_cancellation_that_cannot_be_sent_returns_the_booking_to_its_previous_status(): void
    {
        $booking = $this->booking('confirmed', ['start_date' => today()->addDays(20)]);
        Queue::fake();
        app(BookingService::class)->requestCancel($booking);
        Queue::assertPushed(CancelBookingAtProvider::class);

        (new CancelBookingAtProvider($booking))->failed(new ProviderCallFailed('Could not reach the provider.'));

        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('Could not reach the provider.', $booking->last_error);
        Notification::assertSentTo($this->tourist, BookingStatusChanged::class, fn (BookingStatusChanged $notification) => $notification->cancellationFailed);
    }
}
