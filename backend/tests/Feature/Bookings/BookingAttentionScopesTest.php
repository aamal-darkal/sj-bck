<?php

namespace Tests\Feature\Bookings;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BookingAttentionScopesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();
    }

    private function bookingAged(string $status, int $minutes): Booking
    {
        return Booking::factory()->withStatus($status)->create(['created_at' => now()->subMinutes($minutes), 'updated_at' => now()]);
    }

    public function test_a_booking_is_late_only_after_more_than_24_hours(): void
    {
        $justUnder = $this->bookingAged('pending', 24 * 60 - 1);
        $exactly = $this->bookingAged('pending', 24 * 60);
        $justOver = $this->bookingAged('pending', 24 * 60 + 1);

        $this->assertSame([$justOver->id], Booking::late()->pluck('id')->all());
        $this->assertNull($justUnder->attentionKind());
        $this->assertNull($exactly->attentionKind());
        $this->assertSame('late', $justOver->attentionKind());
    }

    public function test_sending_bookings_become_late_too_but_other_statuses_never_do(): void
    {
        $sending = $this->bookingAged('sending', 3 * 24 * 60);
        $pending = $this->bookingAged('pending', 3 * 24 * 60);

        foreach (['confirmed', 'cancel_requested', 'cancelled'] as $status) {
            $this->bookingAged($status, 30 * 24 * 60);
        }

        $this->assertEqualsCanonicalizing([$sending->id, $pending->id], Booking::late()->pluck('id')->all());
    }

    public function test_rejected_and_failed_bookings_are_always_followed_however_new_or_old(): void
    {
        $newRejected = $this->bookingAged('rejected', 1);
        $oldFailed = $this->bookingAged('failed', 90 * 24 * 60);
        $fresh = $this->bookingAged('pending', 5);
        $confirmed = $this->bookingAged('confirmed', 5 * 24 * 60);

        $this->assertEqualsCanonicalizing([$newRejected->id, $oldFailed->id], Booking::needsAttention()->pluck('id')->all());
        $this->assertSame('rejected', $newRejected->attentionKind());
        $this->assertSame('failed', $oldFailed->attentionKind());
        $this->assertNull($fresh->attentionKind());
        $this->assertNull($confirmed->attentionKind());
    }

    public function test_the_kind_scope_keeps_one_reason(): void
    {
        $late = $this->bookingAged('pending', 25 * 60);
        $rejected = $this->bookingAged('rejected', 10);
        $failed = $this->bookingAged('failed', 10);

        $this->assertSame([$late->id], Booking::ofAttentionKind('late')->pluck('id')->all());
        $this->assertSame([$rejected->id], Booking::ofAttentionKind('rejected')->pluck('id')->all());
        $this->assertSame([$failed->id], Booking::ofAttentionKind('failed')->pluck('id')->all());
    }

    public function test_lateness_ignores_later_updates_of_the_booking(): void
    {
        $booking = $this->bookingAged('pending', 30 * 60);
        $booking->update(['next_poll_at' => now()->addHour()]);

        $this->assertSame('late', $booking->fresh()->attentionKind());
        $this->assertCount(1, Booking::late()->get());
    }

    public function test_the_bookings_table_has_the_status_and_created_at_index(): void
    {
        $this->assertTrue(Schema::hasIndex('bookings', ['status', 'created_at']));
    }
}
