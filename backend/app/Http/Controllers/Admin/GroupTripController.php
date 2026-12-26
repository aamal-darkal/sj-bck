<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexGroupTripsRequest;
use App\Http\Resources\GroupTripResource;
use App\Models\GroupTrip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GroupTripController extends Controller
{
    /**
     * Trips of all offices, latest start first, filtered by their shown status; cancelled and past trips included.
     */
    public function index(IndexGroupTripsRequest $request): AnonymousResourceCollection
    {
        $trips = GroupTrip::query()
            ->when($request->validated('status'), fn (Builder $query, string $status) => $status === 'cancelled'
                ? $query->whereNotNull('cancelled_at')
                : $query->whereCurrentStatus($status))
            ->withSeats()
            ->with('provider')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return GroupTripResource::collection($trips);
    }
}
