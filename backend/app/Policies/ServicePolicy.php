<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ServicePolicy
{
    /**
     * Providers reach only their own services; other services look like they do not exist.
     */
    public function manage(User $user, Service $service): Response
    {
        return $user->providerProfile?->id === $service->provider_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
