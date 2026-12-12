<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Services\Booking\BookingService;
use App\Services\Booking\ProviderBookingClient;
use App\Services\Booking\ProviderCallFailed;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Cancels at the provider a booking the tourist cancelled while it was still being sent: a first attempt and
 * 3 retries (30 s, 2 min, 10 min). The booking stays "cancelled"; when every attempt fails it is flagged for the admin
 * and tried again hourly by bookings:poll.
 */
class CancelAbandonedBookingAtProvider implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $uniqueFor = 3600;

    public function __construct(public Booking $booking) {}

    public function uniqueId(): string
    {
        return (string) $this->booking->id;
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 120, 600];
    }

    public function handle(ProviderBookingClient $client, BookingService $bookings): void
    {
        $booking = $this->booking->fresh();

        if (! $booking || $booking->status !== 'cancelled' || $booking->external_reference === null) {
            return;
        }

        try {
            $client->cancel($booking);
        } catch (ProviderCallFailed $exception) {
            if (! $exception->retryable) {
                $this->fail($exception);

                return;
            }

            throw $exception;
        }

        $bookings->abandonedCancellationSucceeded($booking);
    }

    public function failed(?Throwable $exception): void
    {
        app(BookingService::class)->abandonedCancellationFailed($this->booking, $exception ?? new ProviderCallFailed('Cancellation failed.'));
    }
}
