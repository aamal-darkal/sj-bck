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

    /**
     * Only the main admin may promote tourists to admin or remove admins. Which accounts qualify is
     * checked by the request, so the answer can explain each refusal.
     */
    public function changeRole(User $actor): Response
    {
        return $actor->isMainAdmin()
            ? Response::allow()
            : Response::deny('فقط المدير الرئيسي يستطيع تغيير صلاحيات المدراء.');
    }
}
