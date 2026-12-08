<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Resources\GroupTripRegistrantResource;
use App\Models\GroupTrip;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class GroupTripRegistrationController extends Controller
{
    /**
     * The people registered for the office's own trip, with the contact details it needs.
     */
    public function index(GroupTrip $trip): AnonymousResourceCollection
    {
        Gate::authorize('manage', $trip);

        $registrations = $trip->registrations()
            ->where('status', 'registered')
            ->with('user.contacts')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return GroupTripRegistrantResource::collection($registrations);
    }
}
