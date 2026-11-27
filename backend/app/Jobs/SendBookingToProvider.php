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
 * Sends a new booking to the provider: 3 attempts with increasing waits, then "failed".
 * Every attempt carries the booking's Idempotency-Key, so a retry after a lost answer is safe.
 */
class SendBookingToProvider implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Booking $booking) {}

    /**
     * @return array<int, int> seconds to wait before the 2nd and 3rd attempts
     */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(ProviderBookingClient $client, BookingService $bookings): void
    {
        $booking = $this->booking->fresh();

        if (! $booking || $booking->status !== 'sending') {
            return;
        }

        $booking->increment('attempt_count');

        try {
            $answer = $client->create($booking);
        } catch (ProviderCallFailed $exception) {
            $booking->update(['last_error' => $exception->getMessage()]);

            if (! $exception->retryable) {
                $this->fail($exception);

                return;
            }

            throw $exception;
        }

        $bookings->markSent($booking, $answer);
    }

    public function failed(?Throwable $exception): void
    {
        app(BookingService::class)->markFailed($this->booking, $exception ?? new ProviderCallFailed('Sending failed.'));
    }
}
