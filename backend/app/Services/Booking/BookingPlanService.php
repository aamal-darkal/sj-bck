<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\Service;
use App\Models\User;
use App\Services\PlanCommitments;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Booking from a service page: the platform makes a plan holding only that booking, in one transaction,
 * and removes it again when the booking ends without a result and the tourist added nothing to it.
 */
class BookingPlanService
{
    public function __construct(private BookingService $bookings, private PlanCommitments $commitments) {}

    /**
     * Days a booking covers, which must fit in a plan.
     */
    public static function days(CarbonInterface $start, CarbonInterface $end): int
    {
        return (int) $start->diffInDays($end) + 1;
    }

    /**
     * @param  array{start_date: CarbonInterface, end_date: CarbonInterface, persons: int}  $details
     */
    public function book(User $tourist, Service $service, array $details): Booking
    {
        return DB::transaction(function () use ($tourist, $service, $details): Booking {
            $tripType = collect(['medical', 'educational'])->first(fn (string $type): bool => $service->isAnchorFor($type)) ?? 'tourism';
            $days = self::days($details['start_date'], $details['end_date']);

            $plan = $tourist->plans()->create([
                'title' => 'حجز: '.mb_substr($service->name, 0, 250),
                'trip_type' => $tripType,
                'start_date' => $details['start_date'],
                'duration_days' => $days,
                'travellers' => $details['persons'],
            ]);
            $plan->forceFill(['created_by_booking' => true])->save();

            $itemId = null;

            if ($tripType === 'tourism') {
                $itemId = $this->itemFor($plan, $service, $days)->id;
            } else {
                $plan->update(['anchor_service_id' => $service->id]);
                $this->commitments->sync($plan);
            }

            return $this->bookings->create($tourist, $service, [...$details, 'plan_item_id' => $itemId, 'plan_id' => $plan->id]);
        });
    }

    /**
     * A night-priced service over several days is a stay; anything else is a visit on the first day.
     */
    private function itemFor(Plan $plan, Service $service, int $days): PlanItem
    {
        $isStay = $service->pricing_unit === 'per_night' && $days > 1;

        return $plan->items()->create([
            'item_type' => $isStay ? 'stay' : 'service',
            'service_id' => $service->id,
            'day_no' => 1,
            'end_day_no' => $isStay ? $days : null,
            'start_time' => $isStay ? '14:00' : '09:00',
            'end_time' => $isStay ? '12:00' : '10:00',
            'sort_order' => 0,
        ]);
    }

    /**
     * A rejected, failed or cancelled booking takes its plan with it only when the platform created the plan
     * and it holds nothing else: no other item, appointment, booking or chosen entity.
     */
    public function releaseIfEmpty(Booking $booking): void
    {
        $plan = $booking->plan_id ? Plan::query()->find($booking->plan_id) : null;

        if (! $plan || ! $plan->created_by_booking || $plan->bookings()->whereKeyNot($booking->id)->exists()) {
            return;
        }

        $itemIds = $plan->items()->pluck('id');
        $onlyItsOwnItem = $itemIds->isEmpty() || ($itemIds->count() === 1 && $itemIds->first() === $booking->plan_item_id);
        $onlyItsOwnAnchor = $plan->anchor_service_id === null || $plan->anchor_service_id === $booking->service_id;

        if ($onlyItsOwnItem && $onlyItsOwnAnchor && ! $plan->commitments()->where('source', 'manual')->exists()) {
            $plan->delete();
        }
    }
}
