<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserRoleController extends Controller
{
    /**
     * Promote a tourist to admin or return an admin to tourist. The account keeps its data and is
     * signed out everywhere, so it starts again with the new role.
     */
    public function update(UpdateUserRoleRequest $request, User $user): UserResource
    {
        DB::transaction(function () use ($request, $user): void {
            $user->forceFill(['role' => $request->validated('role')])->save();
            $user->tokens()->delete();
        });

        return UserResource::make($user);
    }
}
