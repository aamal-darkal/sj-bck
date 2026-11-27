<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\UpdateWorkingHoursRequest;
use App\Http\Resources\ProviderProfileResource;
use Illuminate\Support\Facades\DB;

class WorkingHoursController extends Controller
{
    /**
     * Replace the provider's weekly opening hours.
     */
    public function update(UpdateWorkingHoursRequest $request): ProviderProfileResource
    {
        $profile = $request->user()->providerProfile;

        DB::transaction(function () use ($request, $profile): void {
            $profile->workingHours()->delete();
            $profile->workingHours()->createMany($request->validated('hours'));
        });

        return ProviderProfileResource::make(ProfileController::loadDetails($profile));
    }
}
