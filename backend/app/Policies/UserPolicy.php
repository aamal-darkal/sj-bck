<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    /**
     * Admins may block or unblock tourists and providers, but never admins (including themselves).
     */
    public function updateStatus(User $actor, User $user): Response
    {
        if ($actor->role !== 'admin') {
            return Response::deny();
        }

        return $user->role === 'admin'
            ? Response::deny('لا يمكن تغيير حالة حساب مدير.')
            : Response::allow();
    }
}
