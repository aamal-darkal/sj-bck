<?php

namespace App\Http\Controllers\Plans;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plans\PlanCommitmentRequest;
use App\Http\Resources\PlanResource;
use App\Models\Plan;
use App\Models\PlanCommitment;
use Illuminate\Support\Facades\Gate;

/**
 * Manual commitments; every change returns the whole updated plan.
 */
class PlanCommitmentController extends Controller
{
    public function store(PlanCommitmentRequest $request, Plan $plan): PlanResource
    {
        $plan->commitments()->create([...$request->commitmentAttributes(), 'source' => 'manual']);

        return PlanController::detailed($plan);
    }

    public function update(PlanCommitmentRequest $request, PlanCommitment $planCommitment): PlanResource
    {
        $planCommitment->update($request->commitmentAttributes());

        return PlanController::detailed($planCommitment->plan);
    }

    public function destroy(PlanCommitment $planCommitment): PlanResource
    {
        Gate::authorize('manage', $planCommitment);

        $planCommitment->delete();

        return PlanController::detailed($planCommitment->plan);
    }
}
