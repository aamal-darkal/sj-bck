<?php

namespace App\Services\Booking;

use App\Jobs\CancelAbandonedBookingAtProvider;
use App\Jobs\CancelBookingAtProvider;
use App\Jobs\SendBookingToProvider;
use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The platform side of a booking: creating it, applying the provider's answers, and the cancellation flow.
 * Calls to the provider run in queued jobs with retries; this class decides what each outcome means.
 */
class BookingService
{
    public function __construct(
        private ProviderBookingClient $client,
        private NotificationService $notifications,
    ) {}

    /**
     * The price shown before sending, by the service's pricing unit.
     */
    public function quote(Service $service, CarbonInterface $start, CarbonInterface $end, int $persons): float
    {
        $days = (int) $start->diffInDays($end) + 1;
        $price = (float) $service->price;

        return round(match ($service->pricing_unit) {
            'per_night' => $price * max(1, $days - 1),
            'per_day' => $price * $days,
            'per_person' => $price * $persons,
            default => $price,
        }, 2);
    }

    /**
     * @param  array{start_date: CarbonInterface, end_date: CarbonInterface, persons: int, plan_item_id: ?int, plan_id?: ?int, group_trip_id?: ?int, answers?: array<int, array<string, mixed>>}  $details
     */
    public function create(User $tourist, Service $service, array $details): Booking
    {
        $booking = DB::transaction(function () use ($tourist, $service, $details): Booking {
            $booking = Booking::create([
                'user_id' => $tourist->id,
                'service_id' => $service->id,
                'plan_item_id' => $details['plan_item_id'],
                'plan_id' => $details['plan_id'] ?? null,
                'group_trip_id' => $details['group_trip_id'] ?? null,
                'start_date' => $details['start_date'],
                'end_date' => $details['end_date'],
                'persons' => $details['persons'],
                'answers' => ($details['answers'] ?? []) ?: null,
                'quoted_price' => $this->quote($service, $details['start_date'], $details['end_date'], $details['persons']),
                'status' => 'sending',
                'attempt_count' => 0,
            ]);

            $booking->statusHistory()->create(['from_status' => null, 'to_status' => 'sending', 'source' => 'tourist', 'created_at' => now()]);

            return $booking;
        });

        SendBookingToProvider::dispatch($booking)->afterCommit();

        return $booking;
    }

    /**
     * The provider accepted the request. If the tourist cancelled while it was being sent, the booking stays
     * cancelled and the provider is asked to cancel it too.
     */
    public function markSent(Booking $booking, ProviderAnswer $answer): void
    {
        $stillSending = DB::transaction(function () use ($booking, $answer): bool {
            $booking->refresh();
            $booking->external_reference = $answer->reference;
            $booking->last_error = null;

            if ($booking->status !== 'sending') {
                $booking->save();

                return false;
            }

            $this->apply($booking, $answer, 'platform');

            return true;
        });

        if ($stillSending) {
            $this->notifications->notifyProviderOfBooking($booking);

            return;
        }

        CancelAbandonedBookingAtProvider::dispatch($booking);
    }

    /**
     * The provider cancelled a booking the tourist cancelled while it was being sent.
     */
    public function abandonedCancellationSucceeded(Booking $booking): void
    {
        $booking->update(['cancel_failed_at' => null, 'next_poll_at' => null, 'last_error' => null]);
    }

    /**
     * Every attempt to cancel at the provider failed: the booking stays cancelled for the tourist, the admin is told once
     * and follows it up, and bookings:poll tries again hourly until the booking's end date.
     */
    public function abandonedCancellationFailed(Booking $booking, Throwable $exception): void
    {
        $booking->refresh();

        if ($booking->status !== 'cancelled' || $booking->external_reference === null) {
            return;
        }

        $isFirstFailure = $booking->cancel_failed_at === null;

        $booking->update([
            'cancel_failed_at' => $booking->cancel_failed_at ?? now(),
            'last_error' => 'The provider cancellation failed: '.$exception->getMessage(),
            'next_poll_at' => $booking->hasEnded() ? null : now()->addHour(),
        ]);

        if ($isFirstFailure) {
            $this->notifications->notifyAdminsOfFailedProviderCancellation($booking);
        }
    }

    /**
     * Applies a status the provider reported (after sending, polling or cancelling).
     * While a cancellation is pending, only cancelled or rejected end it.
     */
    public function apply(Booking $booking, ProviderAnswer $answer, string $source): void
    {
        $status = $booking->status === 'cancel_requested' && in_array($answer->status, ['pending', 'confirmed'], true)
            ? 'cancel_requested'
            : $answer->status;

        $isStillWaiting = in_array($status, Booking::POLLED, true);
        $booking->last_error = $isStillWaiting && $booking->hasEnded() ? Booking::POLLING_STOPPED_NOTE : null;
        $booking->next_poll_at = $isStillWaiting && ! $booking->hasEnded() ? $booking->nextPollAt() : null;

        if ($status === $booking->status) {
            $booking->save();

            return;
        }

        $booking->recordStatus($status, $source, $answer->raw);
        $this->releaseAutoPlan($booking);
        $this->notifications->notifyTouristOfBooking($booking);

        if ($status === 'cancelled') {
            $this->notifications->notifyProviderOfCancellation($booking);
        }
    }

    private function releaseAutoPlan(Booking $booking): void
    {
        if (in_array($booking->status, ['rejected', 'failed', 'cancelled'], true)) {
            app(BookingPlanService::class)->releaseIfEmpty($booking);
        }
    }

    /**
     * Sending failed for good: this is the only path to "failed".
     */
    public function markFailed(Booking $booking, Throwable $exception): void
    {
        $booking->refresh();

        if ($booking->status !== 'sending') {
            return;
        }

        $booking->last_error = $exception->getMessage();
        $booking->next_poll_at = null;
        $booking->recordStatus('failed', 'platform');
        $this->releaseAutoPlan($booking);
        $this->notifications->notifyTouristOfBooking($booking);
        $this->notifications->notifyAdminsOfFailedBooking($booking);
    }

    /**
     * A booking still waiting on its provider after its end date is no longer checked; it keeps its status.
     *
     * @return bool whether polling was stopped
     */
    public function stopPollingIfEnded(Booking $booking): bool
    {
        if (! in_array($booking->status, Booking::POLLED, true) || ! $booking->hasEnded()) {
            return false;
        }

        $booking->update(['next_poll_at' => null, 'last_error' => Booking::POLLING_STOPPED_NOTE]);

        return true;
    }

    /**
     * Status checks failed: the booking keeps its status and polling continues on schedule.
     */
    public function pollFailed(Booking $booking, Throwable $exception): void
    {
        $booking->refresh();

        if (in_array($booking->status, Booking::POLLED, true) && ! $this->stopPollingIfEnded($booking)) {
            $booking->update(['last_error' => $exception->getMessage(), 'next_poll_at' => $booking->nextPollAt()]);
        }
    }

    /**
     * A booking still being sent is cancelled here; otherwise the provider is asked and "cancelled" waits for its answer.
     */
    public function requestCancel(Booking $booking): void
    {
        if ($booking->status === 'sending') {
            $booking->recordStatus('cancelled', 'tourist');
            $this->releaseAutoPlan($booking);

            return;
        }

        $booking->next_poll_at = null;
        $booking->recordStatus('cancel_requested', 'tourist');
        $this->notifications->notifyProviderOfCancellationRequest($booking);
        CancelBookingAtProvider::dispatch($booking);
    }

    /**
     * The provider could not be asked to cancel: the booking returns to its previous status so the tourist can retry.
     */
    public function cancelFailed(Booking $booking, Throwable $exception): void
    {
        $booking->refresh();

        if ($booking->status !== 'cancel_requested') {
            return;
        }

        $previous = $booking->statusHistory()->where('to_status', 'cancel_requested')->latest('id')->value('from_status') ?? 'pending';
        $booking->last_error = $exception->getMessage();
        $booking->next_poll_at = in_array($previous, Booking::POLLED, true) ? $booking->nextPollAt() : null;
        $booking->recordStatus($previous, 'platform');
        $this->notifications->notifyTouristOfBooking($booking, cancellationFailed: true);
    }
}
