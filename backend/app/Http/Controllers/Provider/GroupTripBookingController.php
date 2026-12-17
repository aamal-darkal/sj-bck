<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\StoreGroupTripBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\GroupTrip;
use App\Services\Booking\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Bookings an office makes at other providers for its group trip, through the same booking flow tourists use.
 * The booking belongs to the office's account, which is the customer the provider sees.
 */
class GroupTripBookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(GroupTrip $trip): AnonymousResourceCollection
    {
        Gate::authorize('manage', $trip);

        return BookingResource::collection(
            $trip->bookings()->with('service.provider.integration')->latest('id')->get()
        );
    }

    /**
     * Saved as "sending"; the request goes to the provider right after (202).
     */
    public function store(StoreGroupTripBookingRequest $request, GroupTrip $trip): JsonResponse
    {
        $booking = DB::transaction(function () use ($request, $trip): Booking {
            $locked = GroupTrip::query()->lockForUpdate()->findOrFail($trip->id);
            abort_if($locked->isCancelled(), 409, 'الرحلة ملغاة.');

            return $this->bookings->create($request->user(), $request->service(), [
                'start_date' => Carbon::parse($request->validated('start_date')),
                'end_date' => Carbon::parse($request->validated('end_date')),
                'persons' => (int) $request->validated('persons'),
                'plan_item_id' => null,
                'group_trip_id' => $locked->id,
                'answers' => $request->answers(),
            ]);
        });

        return $this->detailed($booking)->response()->setStatusCode(202);
    }

    public function show(GroupTrip $trip, Booking $booking): BookingResource
    {
        return $this->detailed($this->ownBooking($trip, $booking));
    }

    public function cancel(GroupTrip $trip, Booking $booking): BookingResource
    {
        $booking = $this->ownBooking($trip, $booking);
        Gate::authorize('cancel', $booking);

        $this->bookings->requestCancel($booking);

        return $this->detailed($booking);
    }

    private function ownBooking(GroupTrip $trip, Booking $booking): Booking
    {
        Gate::authorize('manage', $trip);
        abort_unless($booking->group_trip_id === $trip->id, 404);

        return $booking;
    }

    private function detailed(Booking $booking): BookingResource
    {
        return BookingResource::make($booking->fresh(['service.provider.integration', 'statusHistory']));
    }
}
