<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexPlansRequest;
use App\Http\Resources\AdminPlanResource;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PlanController extends Controller
{
    /**
     * Tourists' plans, newest first, filtered by trip type; only an overview, never the plan's contents.
     */
    public function index(IndexPlansRequest $request): AnonymousResourceCollection
    {
        $plans = Plan::query()
            ->when($request->validated('trip_type'), fn (Builder $query, string $type) => $query->where('trip_type', $type))
            ->with('user')
            ->withCount(['items', 'bookings'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return AdminPlanResource::collection($plans);
    }
}
