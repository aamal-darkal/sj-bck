<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterProviderRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class RegisteredProviderController extends Controller
{
    /**
     * Register a provider account with a pending profile and issue an API token.
     */
    public function store(RegisterProviderRequest $request, NotificationService $notifications): JsonResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::forceCreate([
                ...$request->safe()->only(['name', 'email', 'password']),
                'role' => 'provider',
                'status' => 'active',
            ]);

            $profile = $user->providerProfile()->create([
                ...$request->safe()->only(['main_category_id', 'business_name', 'description']),
                'account_status' => 'pending',
            ]);

            $profile->subCategories()->sync($request->validated('sub_category_ids', []));

            return $user;
        });

        event(new Registered($user));
        $notifications->notifyAdminsOfNewProvider($user->providerProfile);

        return UserResource::make($user->load('providerProfile.subCategories'))
            ->additional(['token' => $user->createToken('web')->plainTextToken])
            ->response()
            ->setStatusCode(201);
    }
}
