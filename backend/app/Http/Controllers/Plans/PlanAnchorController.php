<?php

namespace App\Http\Controllers\Plans;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plans\AnchorRequest;
use App\Http\Requests\Plans\AnchorServicesRequest;
use App\Http\Resources\PlanResource;
use App\Http\Resources\ServiceResource;
use App\Models\Booking;
use App\Models\Plan;
use App\Models\Service;
use App\Services\PlanCommitments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * The anchor service of a medical or educational trip; setting it copies its schedule into the plan.
 */
class PlanAnchorController extends Controller
{
    /**
     * Services that can anchor this plan's trip type.
     */
    public function index(AnchorServicesRequest $request, Plan $plan): AnonymousResourceCollection
    {
        $services = Service::query()
            ->publiclyVisible()
            ->anchorFor($plan->trip_type)
            ->with(['template', 'provider', 'treatmentPhases'])
            ->when($request->validated('search'), fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query->whereLike('services.name', "%{$search}%")
                    ->orWhereHas('provider', fn (Builder $provider) => $provider->whereLike('business_name', "%{$search}%"))
            ))
            ->orderByDesc('avg_rating')
            ->orderBy('services.name')
            ->paginate(20)
            ->withQueryString();

        return ServiceResource::collection($services);
    }

    public function update(AnchorRequest $request, Plan $plan, PlanCommitments $commitments): PlanResource
    {
        $this->ensureAnchorNotBooked($plan, (int) $request->validated('service_id'));

        $plan->update([
            'anchor_service_id' => $request->validated('service_id'),
            'treatment_day' => $request->validated('treatment_day'),
        ]);
        $commitments->sync($plan);

        return PlanController::detailed($plan);
    }

    public function destroy(Plan $plan, PlanCommitments $commitments): PlanResource
    {
        Gate::authorize('manage', $plan);
        $this->ensureAnchorNotBooked($plan);

        $plan->update(['anchor_service_id' => null, 'treatment_day' => null]);
        $commitments->sync($plan);

        return PlanController::detailed($plan);
    }

    /**
     * The chosen entity cannot change or go while its booking in this plan is active.
     */
    private function ensureAnchorNotBooked(Plan $plan, ?int $newServiceId = null): void
    {
        abort_if(
            $plan->anchor_service_id !== null
                && $plan->anchor_service_id !== $newServiceId
                && $plan->bookings()->where('service_id', $plan->anchor_service_id)->whereIn('status', Booking::ACTIVE)->exists(),
            409,
            'للخدمة الأساسية حجز قائم؛ ألغِ الحجز أولاً لتغييرها أو إزالتها.',
        );
    }
}
