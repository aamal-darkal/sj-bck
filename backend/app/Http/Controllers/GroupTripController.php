<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexGroupTripsRequest;
use App\Http\Resources\GroupTripResource;
use App\Models\GroupTrip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GroupTripController extends Controller
{
    /**
     * Upcoming and running trips of approved offices, soonest first. Full and closed trips stay in the list;
     * cancelled and finished trips do not. No registrant data is exposed.
     */
    public function index(IndexGroupTripsRequest $request): AnonymousResourceCollection
    {
        $trips = GroupTrip::query()
            ->publiclyVisible()
            ->whereNull('cancelled_at')
            ->whereDate('end_date', '>=', today())
            ->withSeats()
            ->with(['provider', 'images'])
            ->when($request->validated('status'), fn (Builder $query, string $status) => $query->whereCurrentStatus($status))
            ->when($request->validated('from'), fn (Builder $query, string $from) => $query->whereDate('end_date', '>=', $from))
            ->when($request->validated('to'), fn (Builder $query, string $to) => $query->whereDate('start_date', '<=', $to))
            ->when($request->validated('search'), fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query->whereLike('title', "%{$search}%")->orWhereLike('program', "%{$search}%")
            ))
            ->orderBy('start_date')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return GroupTripResource::collection($trips);
    }

    public function show(int $trip): GroupTripResource
    {
        $trip = GroupTrip::query()->publiclyVisible()->withSeats()->with(['provider', 'images'])->findOrFail($trip);

        return GroupTripResource::make($trip);
    }
}
