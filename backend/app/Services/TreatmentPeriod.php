<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\TreatmentPhase;

/**
 * The treatment of a medical plan: one continuous period of phases counted from the day it starts.
 * It only advises: nothing in the plan is refused because of it.
 */
class TreatmentPeriod
{
    /**
     * The treatment phase of each trip day it covers.
     *
     * @return array<int, TreatmentPhase> keyed by day number
     */
    public function phasesByDay(Plan $plan): array
    {
        $phases = [];
        $day = $plan->treatment_day;

        foreach ($day ? $plan->anchorService?->treatmentPhases ?? [] : [] as $phase) {
            for ($end = $day + $phase->days; $day < $end && $day <= $plan->duration_days; $day++) {
                $phases[$day] = $phase;
            }
        }

        return $phases;
    }

    /**
     * What does not suit the patient on the treatment days: activities above the allowed level, nights booked while
     * no activity is allowed, and a treatment that outlasts the trip.
     *
     * @return array<int, array{code: string, message: string, item_id?: int}>
     */
    public function warnings(Plan $plan): array
    {
        $phases = $this->phasesByDay($plan);

        if ($phases === []) {
            return [];
        }

        $warnings = [];

        foreach ($plan->items as $item) {
            $message = $item->isStay() ? $this->stayNote($item, $phases) : $this->activityProblem($plan, $item, $phases);

            if ($message !== null) {
                $warnings[] = ['code' => $item->isStay() ? 'stay_during_rest' : 'activity_not_allowed', 'item_id' => $item->id, 'message' => $message];
            }
        }

        $lastDay = $plan->treatment_day + $plan->anchorService->treatmentPhases->sum('days') - 1;

        if ($lastDay > $plan->duration_days) {
            $extra = $lastDay - $plan->duration_days;
            $warnings[] = ['code' => 'treatment_exceeds_trip', 'message' => "قد يستمر العلاج بعد نهاية رحلتك (عدد الأيام الإضافية: {$extra}). مدّد الرحلة أو اسأل الجهة عن السفر خلال هذه الفترة."];
        }

        return $warnings;
    }

    /**
     * @param  array<int, TreatmentPhase>  $phases
     */
    private function activityProblem(Plan $plan, PlanItem $item, array $phases): ?string
    {
        $visited = $item->place ?? $item->service;
        $phase = $phases[$item->day_no] ?? null;

        if (! $visited || ! $phase || $item->service_id === $plan->anchor_service_id) {
            return null;
        }

        if ($phase->max_activity === null) {
            return "«{$visited->name}» في اليوم {$item->day_no}، وهو يوم راحة تامة بحسب فترة العلاج. ننصحك بنقله إلى يوم آخر.";
        }

        if ($visited->activity_level === null || $visited->activity_level->rank() <= $phase->max_activity->rank()) {
            return null;
        }

        return "نشاط «{$visited->name}» {$visited->activity_level->label()}، وأعلى نشاط مسموح في اليوم {$item->day_no} بحسب فترة العلاج هو {$phase->max_activity->label()}. ننصحك بنقله إلى يوم آخر.";
    }

    /**
     * @param  array<int, TreatmentPhase>  $phases
     */
    private function stayNote(PlanItem $stay, array $phases): ?string
    {
        $restDays = array_filter(
            range($stay->day_no, max($stay->day_no, $stay->end_day_no - 1)),
            fn (int $day): bool => isset($phases[$day]) && $phases[$day]->max_activity === null,
        );

        return $restDays === []
            ? null
            : 'إقامتك في «'.$stay->service?->name.'» تشمل أيام راحة تامة ('.implode('، ', $restDays).'). تأكد من الجهة الطبية إن كان المريض سيبقى لديها هذه الأيام.';
    }
}
