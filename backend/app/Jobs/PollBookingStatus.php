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
 * Asks the provider for a booking's status: a first attempt and 3 retries (30 s, 2 min, 10 min). When all fail, the booking
 * keeps its status and the next check is scheduled as usual.
 */
class PollBookingStatus implements ShouldBeUnique, ShouldQueue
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

        if (! $booking || ! in_array($booking->status, Booking::POLLED, true) || $booking->external_reference === null || $bookings->stopPollingIfEnded($booking)) {
            return;
        }

        try {
            $answer = $client->status($booking);
        } catch (ProviderCallFailed $exception) {
            if (! $exception->retryable) {
                $this->fail($exception);

                return;
            }

            throw $exception;
        }

        $bookings->apply($booking, $answer, 'provider_poll');
    }

    public function failed(?Throwable $exception): void
    {
        app(BookingService::class)->pollFailed($this->booking, $exception ?? new ProviderCallFailed('Status check failed.'));
    }
}
