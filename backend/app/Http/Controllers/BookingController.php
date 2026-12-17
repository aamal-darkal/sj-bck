<?php

namespace App\Http\Controllers;

use App\Http\Requests\Bookings\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\Booking\BookingPlanService;
use App\Services\Booking\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * The tourist's bookings. Sending, status checks and cancellation run against the provider's system in the background.
 */
class BookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $bookings = Booking::query()
            ->whereBelongsTo($request->user())
            ->with(['service.provider.integration', 'planItem'])
            ->latest('id')
            ->paginate(20);

        return BookingResource::collection($bookings);
    }

    /**
     * Saved as "sending"; the request goes to the provider right after (202).
     */
    public function store(StoreBookingRequest $request, BookingPlanService $plans): JsonResponse
    {
        $booking = $request->createsPlan()
            ? $plans->book($request->user(), $request->service(), $request->details())
            : $this->bookings->create($request->user(), $request->service(), $request->details());

        return $this->detailed($booking)->response()->setStatusCode(202);
    }

    public function show(Booking $booking): BookingResource
    {
        Gate::authorize('view', $booking);

        return $this->detailed($booking);
    }

    public function cancel(Booking $booking): BookingResource
    {
        Gate::authorize('cancel', $booking);

        $this->bookings->requestCancel($booking);

        return $this->detailed($booking);
    }

    private function detailed(Booking $booking): BookingResource
    {
        return BookingResource::make($booking->fresh(['service.provider.integration', 'planItem', 'statusHistory']));
    }
}
