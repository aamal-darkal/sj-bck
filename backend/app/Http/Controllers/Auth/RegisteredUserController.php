<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterTouristRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;

class RegisteredUserController extends Controller
{
    /**
     * Register a tourist account and issue an API token.
     */
    public function store(RegisterTouristRequest $request): JsonResponse
    {
        $user = User::forceCreate([...$request->validated(), 'role' => 'tourist', 'status' => 'active']);

        event(new Registered($user));

        return UserResource::make($user)
            ->additional(['token' => $user->createToken('web')->plainTextToken])
            ->response()
            ->setStatusCode(201);
    }
}
