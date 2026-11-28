<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

class UserRoleController extends Controller
{
    /**
     * Promote a tourist to admin or return an admin to tourist. The account keeps its data and is
     * signed out everywhere, so it starts again with the new role.
     */
    public function update(UpdateUserRoleRequest $request, User $user, NotificationService $notifications): UserResource
    {
        DB::transaction(function () use ($request, $user, $notifications): void {
            $user->forceFill(['role' => $request->validated('role')])->save();
            $user->tokens()->delete();

            if ($user->role === 'tourist') {
                $notifications->forgetAdminNotifications($user);
            }
        });

        return UserResource::make($user);
    }
}
