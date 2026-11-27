<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BookingPolicy
{
    /**
     * Tourists reach only their own bookings; others look like they do not exist.
     */
    public function view(User $user, Booking $booking): Response
    {
        return $user->id === $booking->user_id ? Response::allow() : Response::denyAsNotFound();
    }

    public function cancel(User $user, Booking $booking): Response
    {
        if ($user->id !== $booking->user_id) {
            return Response::denyAsNotFound();
        }

        $problem = $booking->cancellationProblem();

        return $problem === null ? Response::allow() : Response::deny($problem);
    }

    /**
     * Providers see the bookings of their own services (read-only).
     */
    public function viewAsProvider(User $user, Booking $booking): Response
    {
        return $user->providerProfile && $booking->service->provider_id === $user->providerProfile->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
