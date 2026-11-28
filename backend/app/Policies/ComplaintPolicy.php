<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ComplaintPolicy
{
    /**
     * An admin never resolves, rejects or annotates a complaint they filed themselves.
     */
    public function handle(User $admin, Complaint $complaint): Response
    {
        return $complaint->user_id === $admin->id
            ? Response::deny('لا يمكنك معالجة شكوى قدّمتها بنفسك؛ يعالجها مدير آخر.')
            : Response::allow();
    }
}
