<?php

namespace App\Policies;

use App\Models\GroupTrip;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class GroupTripPolicy
{
    /**
     * Only providers whose main category offers group trips (tourism offices) may publish them.
     */
    public function publish(User $user): Response
    {
        return $user->providerProfile?->mainCategory?->offers_group_trips
            ? Response::allow()
            : Response::deny('تصنيف حسابك لا يتيح نشر رحلات المجموعات.');
    }

    /**
     * Offices reach only their own trips; other trips look like they do not exist.
     */
    public function manage(User $user, GroupTrip $trip): Response
    {
        return $user->providerProfile?->id === $trip->provider_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
