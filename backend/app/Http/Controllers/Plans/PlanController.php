<?php

namespace App\Http\Controllers\Plans;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plans\PlanRequest;
use App\Http\Resources\PlanResource;
use App\Models\Booking;
use App\Models\Plan;
use App\Services\CostCalculator;
use App\Services\PlanCommitments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PlanController extends Controller
{
    /**
     * The tourist's plans, newest trips first.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $plans = Plan::query()
            ->whereBelongsTo($request->user())
            ->with('transportMode')
            ->orderByDesc('start_date')
            ->paginate(20);

        return PlanResource::collection($plans);
    }

    public function store(PlanRequest $request): JsonResponse
    {
        $plan = $request->user()->plans()->create($request->validated());

        return self::detailed($plan)->response()->setStatusCode(201);
    }

    public function show(Plan $plan): PlanResource
    {
        Gate::authorize('manage', $plan);

        return self::detailed($plan, changed: false);
    }

    /**
     * Changing the trip type drops an anchor that no longer fits; changing dates re-reads the anchor schedule.
     */
    public function update(PlanRequest $request, Plan $plan, PlanCommitments $commitments): PlanResource
    {
        $plan->update($request->validated());

        if ($plan->anchorService && ! $plan->anchorService->isAnchorFor($plan->trip_type)) {
            $plan->update(['anchor_service_id' => null, 'treatment_day' => null]);
        }

        if ($plan->wasChanged(['trip_type', 'start_date', 'duration_days', 'anchor_service_id'])) {
            $commitments->sync($plan);
        }

        return self::detailed($plan);
    }

    public function destroy(Plan $plan): Response
    {
        Gate::authorize('manage', $plan);
        abort_if(
            $plan->bookings()->whereIn('bookings.status', Booking::ACTIVE)->exists(),
            409,
            'لهذه الخطة حجوزات قائمة؛ ألغِ الحجوزات أولاً لحذف الخطة.',
        );

        $plan->delete();

        return response()->noContent();
    }

    /**
     * The plan with its items and cost summary; the cost is recalculated after a change, otherwise read from the plan.
     * A read also rebuilds the anchor commitments when the provider changed the anchor schedule since.
     */
    public static function detailed(Plan $plan, bool $changed = true): PlanResource
    {
        $calculator = app(CostCalculator::class);

        $scheduleChanged = ! $changed && $plan->anchor_service_id !== null && app(PlanCommitments::class)->syncIfOutdated($plan);

        if ($changed || $scheduleChanged) {
            $plan->resequenceItems();
            $cost = $calculator->recalculate(
                $plan->fresh(['transportMode', 'anchorService', 'commitments.service', 'items.place.workingHours', 'items.service.provider']),
                $scheduleChanged ? [['code' => 'commitments_changed', 'message' => 'تغيّر جدول الخدمة الأساسية، فحُدّثت مواعيدها في الخطة. راجع أيامك.']] : [],
            );
        } else {
            $cost = $calculator->current($plan);
        }

        return PlanResource::make($plan->fresh([
            'transportMode', 'anchorService.provider.integration', 'anchorService.bookingConfig', 'anchorService.treatmentPhases', 'commitments',
            'items.place', 'items.service.provider.integration', 'items.service.bookingConfig', 'items.activeBooking',
        ]))->withCost($cost);
    }
}
