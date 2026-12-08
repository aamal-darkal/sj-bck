<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterGroupTripRequest;
use App\Http\Resources\GroupTripRegistrationResource;
use App\Models\GroupTrip;
use App\Models\GroupTripRegistration;
use App\Services\GroupTripRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GroupTripRegistrationController extends Controller
{
    public function __construct(private GroupTripRegistrationService $registrations) {}

    /**
     * The tourist's active registrations, soonest trip first; cancelled ones are kept out.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $registrations = $request->user()->groupTripRegistrations()
            ->where('status', 'registered')
            ->with(['trip' => fn ($trip) => $trip->withSeats()->with('provider')])
            ->get()
            ->sortBy(fn (GroupTripRegistration $registration) => $registration->trip->start_date)
            ->values();

        return GroupTripRegistrationResource::collection($registrations);
    }

    /**
     * The tourist's registration for this trip, or null.
     */
    public function show(Request $request, GroupTrip $trip): JsonResponse|GroupTripRegistrationResource
    {
        $registration = $trip->registrations()->where('user_id', $request->user()->id)->where('status', 'registered')->first();

        return $registration ? GroupTripRegistrationResource::make($registration) : response()->json(['data' => null]);
    }

    /**
     * Register, or change the number of persons.
     */
    public function update(RegisterGroupTripRequest $request, GroupTrip $trip): GroupTripRegistrationResource
    {
        abort_unless(GroupTrip::query()->publiclyVisible()->whereKey($trip->id)->exists(), 404);

        return GroupTripRegistrationResource::make(
            $this->registrations->save($request->user(), $trip, $request->validated('persons'))
        );
    }

    public function destroy(Request $request, GroupTrip $trip): GroupTripRegistrationResource
    {
        return GroupTripRegistrationResource::make($this->registrations->cancel($request->user(), $trip));
    }
}
