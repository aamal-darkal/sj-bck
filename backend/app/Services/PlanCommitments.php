<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\ServicePeriod;

/**
 * Copies the anchor service's commitment periods that fall inside the trip into the plan.
 *
 * A period applies to a trip day when the day is within its date range (if it has one) and on its weekday
 * (if it has one; 0 = Saturday … 6 = Friday). Each applying period gives one commitment on that day.
 */
class PlanCommitments
{
    /**
     * Replaces the plan's service commitments; manual commitments are kept.
     */
    public function sync(Plan $plan): void
    {
        $plan->commitments()->where('source', 'service')->delete();
        $anchor = $plan->anchorService()->with('periods')->first();

        if (! $anchor || ! $plan->allowsAnchor()) {
            return;
        }

        $kind = $plan->trip_type === 'medical' ? 'medical_appointment' : 'study_period';
        $periods = $anchor->periods->where('kind', 'commitment');
        $rows = [];

        for ($day = 1; $day <= $plan->duration_days; $day++) {
            $date = $plan->dateOfDay($day);

            foreach ($periods->filter(fn (ServicePeriod $period): bool => $this->appliesOn($period, $date->toDateString(), ($date->dayOfWeek + 1) % 7)) as $period) {
                $rows[] = [
                    'service_id' => $anchor->id,
                    'kind' => $kind,
                    'source' => 'service',
                    'start_at' => $date->setTimeFromTimeString($period->start_time),
                    'end_at' => $date->setTimeFromTimeString($period->end_time),
                    'title' => $period->note ?: $anchor->name,
                ];
            }
        }

        $plan->commitments()->createMany($rows);
    }

    private function appliesOn(ServicePeriod $period, string $date, int $weekday): bool
    {
        return ($period->start_date === null || $period->start_date->toDateString() <= $date)
            && ($period->end_date === null || $date <= $period->end_date->toDateString())
            && ($period->day_of_week === null || $period->day_of_week === $weekday);
    }
}
