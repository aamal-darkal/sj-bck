<?php

namespace App\Http\Controllers\Plans;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plans\PlanRequest;
use App\Http\Resources\PlanResource;
use App\Models\Plan;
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

        return PlanResource::make(self::loadDetails($plan))->response()->setStatusCode(201);
    }

    public function show(Plan $plan): PlanResource
    {
        Gate::authorize('manage', $plan);

        return PlanResource::make(self::loadDetails($plan));
    }

    public function update(PlanRequest $request, Plan $plan): PlanResource
    {
        $plan->update($request->validated());

        return PlanResource::make(self::loadDetails($plan));
    }

    public function destroy(Plan $plan): Response
    {
        Gate::authorize('manage', $plan);

        $plan->delete();

        return response()->noContent();
    }

    public static function loadDetails(Plan $plan): Plan
    {
        return $plan->load(['transportMode', 'items.place', 'items.service.provider']);
    }
}
