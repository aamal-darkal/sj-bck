<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexUsersRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    /**
     * List users, filtered by role, status and a name/email search.
     */
    public function index(IndexUsersRequest $request): AnonymousResourceCollection
    {
        $users = User::query()
            ->with('providerProfile')
            ->when($request->validated('role'), fn (Builder $query, string $role) => $query->where('role', $role))
            ->when($request->validated('status'), fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($request->validated('search'), fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query->whereLike('name', "%{$search}%")->orWhereLike('email', "%{$search}%")
            ))
            ->latest('id')
            ->paginate(20);

        return UserResource::collection($users);
    }

    /**
     * Show a user with their provider profile, if any.
     */
    public function show(User $user): UserResource
    {
        return UserResource::make($user->load('providerProfile.subCategories'));
    }
}
