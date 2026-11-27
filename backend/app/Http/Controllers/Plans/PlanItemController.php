<?php

namespace App\Http\Controllers\Plans;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plans\PlanItemRequest;
use App\Http\Resources\PlanResource;
use App\Models\Plan;
use App\Models\PlanItem;
use Illuminate\Support\Facades\Gate;

/**
 * Items are saved one at a time; every change returns the whole updated plan.
 */
class PlanItemController extends Controller
{
    public function store(PlanItemRequest $request, Plan $plan): PlanResource
    {
        $plan->items()->create([...$this->attributes($request), 'sort_order' => 0]);

        return $this->planResponse($plan);
    }

    public function update(PlanItemRequest $request, PlanItem $planItem): PlanResource
    {
        $planItem->update($this->attributes($request));

        return $this->planResponse($planItem->plan);
    }

    public function destroy(PlanItem $planItem): PlanResource
    {
        Gate::authorize('manage', $planItem->plan);

        $planItem->delete();

        return $this->planResponse($planItem->plan);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(PlanItemRequest $request): array
    {
        return [
            'item_type' => $request->validated('item_type'),
            'day_no' => $request->validated('day_no'),
            'end_day_no' => $request->validated('end_day_no'),
            'place_id' => $request->validated('place_id'),
            'service_id' => $request->validated('service_id'),
            'start_time' => $request->validated('start_time'),
            'end_time' => $request->validated('end_time'),
        ];
    }

    private function planResponse(Plan $plan): PlanResource
    {
        $plan->resequenceItems();

        return PlanResource::make(PlanController::loadDetails($plan->fresh()));
    }
}
