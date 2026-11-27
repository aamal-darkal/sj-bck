<?php

namespace App\Console\Commands;

use App\Jobs\PollBookingStatus;
use App\Models\Booking;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Queues a status check for every booking whose next check is due (scheduled every minute).
 */
#[Signature('bookings:poll')]
#[Description('Check the status of bookings that are waiting on their provider')]
class PollBookings extends Command
{
    public function handle(): int
    {
        $due = Booking::query()
            ->whereIn('status', Booking::POLLED)
            ->whereNotNull('external_reference')
            ->where('next_poll_at', '<=', now())
            ->orderBy('next_poll_at')
            ->get();

        $due->each(fn (Booking $booking) => PollBookingStatus::dispatch($booking));
        $this->info("Queued {$due->count()} status checks.");

        return self::SUCCESS;
    }
}
