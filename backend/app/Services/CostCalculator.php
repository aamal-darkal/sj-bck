<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\PlanItem;
use App\Services\Distance\DistanceService;
use App\Services\Distance\Stop;
use Illuminate\Support\Collection;

/**
 * Estimates a plan's cost and stores it on the plan and its items.
 *
 * - Items: a place costs its entry price per traveller (no price = unknown); a service follows its pricing unit;
 *   a stay is charged for each night between check-in and check-out.
 * - Transport: each day goes from its base (the accommodation of the previous night, otherwise the trip start)
 *   through the day's stops in time order and back to the night's base; each leg costs distance × price per km.
 * - The range applies ±10% to transport only, the estimated part; item prices are exact.
 */
class CostCalculator
{
    public const TRANSPORT_MARGIN = 0.10;

    public function __construct(private DistanceService $distances) {}

    /**
     * @return array<string, mixed> the cost summary returned with the plan
     */
    public function recalculate(Plan $plan): array
    {
        $plan->loadMissing(['transportMode', 'items.place.workingHours', 'items.service.provider']);
        $items = $plan->items;
        $pricePerKm = $plan->transportMode ? (float) $plan->transportMode->price_per_km : null;
        $warnings = [];
        $legsPerItem = [];
        $days = [];
        $hasLegs = false;
        $approximate = false;
        $transportKm = 0.0;

        for ($day = 1; $day <= $plan->duration_days; $day++) {
            $route = $this->route($plan, $items, $day);
            $dayLegs = [];

            if (count($route) >= 2) {
                $legs = $this->distances->legs(array_column($route, 'stop'));

                foreach ($legs as $index => $leg) {
                    $toItem = $route[$index + 1]['item'];
                    $hasLegs = true;
                    $approximate = $approximate || $leg->isApproximate();
                    $transportKm += $leg->distanceKm;
                    $dayLegs[] = [
                        'to_item_id' => $toItem?->id,
                        'distance_km' => round($leg->distanceKm, 2),
                        'duration_minutes' => round($leg->durationMinutes),
                        'cost' => $pricePerKm === null ? null : round($leg->distanceKm * $pricePerKm, 2),
                        'approximate' => $leg->isApproximate(),
                    ];

                    if ($toItem) {
                        $legsPerItem[$toItem->id] = $leg;
                    }
                }
            }

            $days[] = ['day_no' => $day, 'date' => $plan->dateOfDay($day)->toDateString(), 'legs' => $dayLegs];
        }

        $unknownPrices = [];
        $itemsCost = 0.0;

        foreach ($items as $item) {
            $cost = $this->itemCost($item, $plan->travellers);
            $leg = $legsPerItem[$item->id] ?? null;

            if ($cost === null && $item->item_type === 'place') {
                $unknownPrices[] = $item->place?->name;
            }

            $itemsCost += $cost ?? 0;
            $this->store($item, [
                'item_cost' => $cost,
                'distance_km_from_prev' => $leg ? round($leg->distanceKm, 2) : null,
                'transport_cost' => $leg && $pricePerKm !== null ? round($leg->distanceKm * $pricePerKm, 2) : null,
            ]);

            if ($problem = $this->openingHoursProblem($plan, $item)) {
                $warnings[] = ['code' => 'outside_opening_hours', 'item_id' => $item->id, 'message' => $problem];
            }
        }

        $transportCost = $pricePerKm === null ? null : round($transportKm * $pricePerKm, 2);
        $costMin = round($itemsCost + ($transportCost ?? 0) * (1 - self::TRANSPORT_MARGIN), 2);
        $costMax = round($itemsCost + ($transportCost ?? 0) * (1 + self::TRANSPORT_MARGIN), 2);

        if ($unknownPrices !== []) {
            $warnings[] = ['code' => 'unknown_prices', 'message' => 'أسعار غير متوفرة: '.implode('، ', array_filter($unknownPrices)).'. لا يمكن ضمان الالتزام بالميزانية.'];
        }

        if ($hasLegs && $pricePerKm === null) {
            $warnings[] = ['code' => 'no_transport_mode', 'message' => 'اختر نمط تنقل لتقدير تكلفة التنقل.'];
        }

        if ($approximate) {
            $warnings[] = ['code' => 'approximate_distance', 'message' => 'بعض المسافات تقريبية لتعذر الوصول إلى خدمة الطرق.'];
        }

        if ($plan->budget !== null && $costMax > (float) $plan->budget) {
            $warnings[] = ['code' => 'over_budget', 'message' => "قد تتجاوز التكلفة الميزانية: حتى {$costMax} $ مقابل {$plan->budget} $."];
        }

        $summary = [
            'items_cost' => round($itemsCost, 2),
            'transport_km' => round($transportKm, 2),
            'transport_cost' => $transportCost,
            'cost_min' => $costMin,
            'cost_max' => $costMax,
            'budget' => $plan->budget,
            'days' => $days,
            'warnings' => $warnings,
        ];

        $plan->update(['cost_min' => $costMin, 'cost_max' => $costMax, 'cost_summary' => $summary, 'cost_calculated_at' => now()]);

        return $summary;
    }

    /**
     * The stored summary, recalculated only when there is none yet, a place, service or transport mode in the plan
     * changed since, or approximate legs are due for an OSRM retry.
     *
     * @return array<string, mixed>
     */
    public function current(Plan $plan): array
    {
        return $this->isDue($plan) ? $this->recalculate($plan) : $plan->cost_summary;
    }

    private function isDue(Plan $plan): bool
    {
        if ($plan->cost_summary === null || $plan->cost_calculated_at === null) {
            return true;
        }

        $calculatedAt = $plan->cost_calculated_at;
        $catalogChanged = $plan->items()
            ->where(fn ($items) => $items
                ->whereHas('place', fn ($place) => $place->where('updated_at', '>', $calculatedAt))
                ->orWhereHas('service', fn ($service) => $service->where('updated_at', '>', $calculatedAt)))
            ->exists()
            || $plan->transportMode()->where('updated_at', '>', $calculatedAt)->exists();

        if ($catalogChanged) {
            return true;
        }

        $hasApproximateLegs = collect($plan->cost_summary['days'] ?? [])
            ->flatMap(fn (array $day): array => $day['legs'])
            ->contains('approximate', true);

        return $hasApproximateLegs && $plan->cost_calculated_at->lte(now()->subHours(DistanceService::APPROXIMATE_RETRY_HOURS));
    }

    /**
     * The day's route: base, located stops in time order, night base.
     *
     * @param  Collection<int, PlanItem>  $items
     * @return array<int, array{stop: Stop, item: PlanItem|null}>
     */
    private function route(Plan $plan, Collection $items, int $day): array
    {
        $previousNight = $items->first(fn (PlanItem $item): bool => $item->isStay() && $item->day_no < $day && $day <= $item->end_day_no);
        $thisNight = $items->first(fn (PlanItem $item): bool => $item->isStay() && $item->day_no <= $day && $day < $item->end_day_no);
        $startPoint = $plan->start_latitude !== null ? Stop::point((float) $plan->start_latitude, (float) $plan->start_longitude) : null;

        $startBase = $this->stayStop($previousNight) ?? $startPoint;
        $endBase = $this->stayStop($thisNight) ?? $startBase;

        $route = $startBase ? [['stop' => $startBase, 'item' => null]] : [];

        foreach ($items->where('day_no', $day)->reject(fn (PlanItem $item): bool => $item->isStay()) as $item) {
            if ($stop = $this->itemStop($item)) {
                $route[] = ['stop' => $stop, 'item' => $item];
            }
        }

        if ($endBase && count($route) > ($startBase ? 1 : 0)) {
            $route[] = ['stop' => $endBase, 'item' => null];
        }

        return count($route) >= 2 ? $route : [];
    }

    private function itemStop(PlanItem $item): ?Stop
    {
        return match ($item->item_type) {
            'place' => $item->place ? Stop::place($item->place) : null,
            'service' => $item->service?->latitude !== null ? Stop::service($item->service) : null,
            default => null,
        };
    }

    private function stayStop(?PlanItem $stay): ?Stop
    {
        return $stay?->service?->latitude !== null ? Stop::service($stay->service) : null;
    }

    private function itemCost(PlanItem $item, int $travellers): ?float
    {
        if ($item->item_type === 'place') {
            return $item->place?->entry_price === null ? null : round((float) $item->place->entry_price * $travellers, 2);
        }

        if (! in_array($item->item_type, ['service', 'stay'], true) || ! $item->service) {
            return $item->item_type === 'free_time' ? 0.0 : null;
        }

        $price = (float) $item->service->price;
        $nights = $item->isStay() ? max(1, $item->end_day_no - $item->day_no) : 1;

        return round(match ($item->service->pricing_unit) {
            'per_person' => $price * $travellers * $nights,
            'per_night', 'per_day' => $price * $nights,
            default => $price,
        }, 2);
    }

    /**
     * A visit to a place that is not open for the whole visit (0 = Saturday … 6 = Friday).
     */
    private function openingHoursProblem(Plan $plan, PlanItem $item): ?string
    {
        $place = $item->place;

        if ($item->item_type !== 'place' || ! $place || $place->is_always_open) {
            return null;
        }

        $weekday = ($plan->dateOfDay($item->day_no)->dayOfWeek + 1) % 7;
        [$start, $end] = [substr($item->start_time, 0, 5), substr($item->end_time, 0, 5)];
        $fits = $place->workingHours
            ->where('day_of_week', $weekday)
            ->contains(fn ($shift): bool => substr($shift->opens_at, 0, 5) <= $start && $end <= substr($shift->closes_at, 0, 5));

        return $fits ? null : "«{$place->name}» ليس مفتوحاً طوال وقت الزيارة في اليوم {$item->day_no}.";
    }

    /**
     * @param  array<string, float|null>  $values
     */
    private function store(PlanItem $item, array $values): void
    {
        $item->fill($values);

        if ($item->isDirty()) {
            $item->save();
        }
    }
}
