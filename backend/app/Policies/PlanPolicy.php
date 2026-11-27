<?php

namespace App\Policies;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PlanPolicy
{
    /**
     * Tourists reach only their own plans; other plans look like they do not exist.
     */
    public function manage(User $user, Plan $plan): Response
    {
        return $user->id === $plan->user_id ? Response::allow() : Response::denyAsNotFound();
    }
}
