<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\IndexBookingsRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Bookings of the provider's services, read-only: providers accept or reject them in their own system.
 */
class BookingController extends Controller
{
    public function index(IndexBookingsRequest $request): AnonymousResourceCollection
    {
        $status = $request->validated('status');

        $bookings = Booking::query()
            ->whereHas('service', fn (Builder $service) => $service->where('provider_id', $request->user()->providerProfile->id))
            ->when($status, fn (Builder $query, string $value) => $query->where('status', $value))
            ->with(['service.provider.integration', 'user'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return BookingResource::collection($bookings);
    }

    public function show(Booking $booking): BookingResource
    {
        Gate::authorize('viewAsProvider', $booking);

        return BookingResource::make($booking->load(['service.provider.integration', 'user', 'statusHistory']));
    }
}
