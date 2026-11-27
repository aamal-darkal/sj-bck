<?php

namespace App\Policies;

use App\Models\PlanCommitment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PlanCommitmentPolicy
{
    /**
     * Only the plan owner, and only manual commitments; service ones follow the anchor service's schedule.
     */
    public function manage(User $user, PlanCommitment $commitment): Response
    {
        if ($user->id !== $commitment->plan->user_id) {
            return Response::denyAsNotFound();
        }

        return $commitment->isManual()
            ? Response::allow()
            : Response::deny('هذا الموعد من جدول الخدمة الأساسية؛ غيّر الخدمة الأساسية لتغييره.');
    }
}
