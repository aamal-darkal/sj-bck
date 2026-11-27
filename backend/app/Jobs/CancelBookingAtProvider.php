<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Services\Booking\BookingService;
use App\Services\Booking\ProviderBookingClient;
use App\Services\Booking\ProviderCallFailed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Asks the provider to cancel: a first attempt and 3 retries (30 s, 2 min, 10 min). "cancelled" is set only from the provider's answer;
 * when every attempt fails, the booking returns to its previous status.
 */
class CancelBookingAtProvider implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public function __construct(public Booking $booking) {}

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

        if (! $booking || $booking->status !== 'cancel_requested') {
            return;
        }

        try {
            $answer = $client->cancel($booking);
        } catch (ProviderCallFailed $exception) {
            if (! $exception->retryable) {
                $this->fail($exception);

                return;
            }

            throw $exception;
        }

        $bookings->apply($booking, $answer, 'platform');
    }

    public function failed(?Throwable $exception): void
    {
        app(BookingService::class)->cancelFailed($this->booking, $exception ?? new ProviderCallFailed('Cancellation failed.'));
    }
}
