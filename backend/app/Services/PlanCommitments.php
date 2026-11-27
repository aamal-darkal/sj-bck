<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\PlanCommitment;
use App\Models\Service;
use App\Models\ServicePeriod;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Copies the anchor service's commitment periods that fall inside the trip into the plan. A student attends all of
 * them; a patient takes one appointment, the first one on the day the treatment starts.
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
        $plan->commitments()->createMany($this->expected($plan));
    }

    /**
     * Rebuilds the service commitments when the anchor schedule no longer gives the stored ones
     * (a period was added, changed or removed by the provider).
     *
     * @return bool whether they were rebuilt
     */
    public function syncIfOutdated(Plan $plan): bool
    {
        $key = fn (array $row): string => implode('|', [$row['start_at'], $row['end_at'], $row['title']]);
        $expected = collect($this->expected($plan))
            ->map(fn (array $row): string => $key([...$row, 'start_at' => $row['start_at']->toDateTimeString(), 'end_at' => $row['end_at']->toDateTimeString()]))
            ->sort()
            ->values();
        $stored = $plan->commitments()->where('source', 'service')->get()
            ->map(fn (PlanCommitment $commitment): string => $key(['start_at' => $commitment->start_at->toDateTimeString(), 'end_at' => $commitment->end_at->toDateTimeString(), 'title' => $commitment->title]))
            ->sort()
            ->values();

        if ($expected->all() === $stored->all()) {
            return false;
        }

        $this->sync($plan);

        return true;
    }

    /**
     * @return array<int, array<string, mixed>> the service commitments the anchor schedule gives for the trip
     */
    private function expected(Plan $plan): array
    {
        $anchor = $plan->anchorService()->with('periods')->first();

        if (! $anchor || ! $plan->allowsAnchor()) {
            return [];
        }

        $isMedical = $plan->trip_type === 'medical';
        $days = $isMedical ? array_filter([$plan->treatment_day]) : range(1, $plan->duration_days);
        $rows = [];

        foreach ($days as $day) {
            $date = $plan->dateOfDay($day);
            $periods = $this->periodsOn($anchor, $date);

            foreach ($isMedical ? $periods->take(1) : $periods as $period) {
                $rows[] = [
                    'service_id' => $anchor->id,
                    'kind' => $isMedical ? 'medical_appointment' : 'study_period',
                    'source' => 'service',
                    'start_at' => $date->setTimeFromTimeString($period->start_time),
                    'end_at' => $date->setTimeFromTimeString($period->end_time),
                    'title' => $period->note ?: $anchor->name,
                ];
            }
        }

        return $rows;
    }

    /**
     * The trip days on which the service takes patients, or null when its provider defined no appointments.
     *
     * @return array<int, int>|null
     */
    public function availableDays(Plan $plan, Service $service): ?array
    {
        if (! $service->periods->contains('kind', 'commitment')) {
            return null;
        }

        return array_values(array_filter(
            range(1, $plan->duration_days),
            fn (int $day): bool => $this->periodsOn($service, $plan->dateOfDay($day))->isNotEmpty(),
        ));
    }

    /**
     * @return Collection<int, ServicePeriod>
     */
    private function periodsOn(Service $service, CarbonImmutable $date): Collection
    {
        return $service->periods
            ->where('kind', 'commitment')
            ->filter(fn (ServicePeriod $period): bool => $this->appliesOn($period, $date->toDateString(), ($date->dayOfWeek + 1) % 7))
            ->sortBy('start_time');
    }

    private function appliesOn(ServicePeriod $period, string $date, int $weekday): bool
    {
        return ($period->start_date === null || $period->start_date->toDateString() <= $date)
            && ($period->end_date === null || $date <= $period->end_date->toDateString())
            && ($period->day_of_week === null || $period->day_of_week === $weekday);
    }
}
