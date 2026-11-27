<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Http\Resources\UserResource;
use App\Models\User;

class UserStatusController extends Controller
{
    /**
     * Block or unblock a user. Blocking revokes all of the user's API tokens.
     */
    public function update(UpdateUserStatusRequest $request, User $user): UserResource
    {
        $user->forceFill(['status' => $request->validated('status')])->save();

        if ($user->isBlocked()) {
            $user->tokens()->delete();
        }

        return UserResource::make($user);
    }
}
