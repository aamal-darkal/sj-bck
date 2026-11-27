<?php

namespace App\Policies;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProviderProfilePolicy
{
    /**
     * Only admins review provider accounts, and only while they are pending.
     */
    public function review(User $user, ProviderProfile $providerProfile): Response
    {
        if ($user->role !== 'admin') {
            return Response::deny();
        }

        return $providerProfile->account_status === 'pending'
            ? Response::allow()
            : Response::deny('تمت مراجعة حساب هذا المزود مسبقاً.');
    }

    /**
     * Providers edit their own profile while pending or approved; a rejected profile is read-only.
     */
    public function edit(User $user, ProviderProfile $providerProfile): Response
    {
        if ($user->id !== $providerProfile->user_id) {
            return Response::denyAsNotFound();
        }

        return $providerProfile->account_status === 'rejected'
            ? Response::deny('لا يمكن تعديل ملف مزود مرفوض.')
            : Response::allow();
    }
}
