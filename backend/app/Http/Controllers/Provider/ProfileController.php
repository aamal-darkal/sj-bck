<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\UpdateProfileRequest;
use App\Http\Resources\ProviderProfileResource;
use App\Models\ProviderProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    /**
     * The signed-in provider's full profile, whatever its review status.
     */
    public function show(Request $request): ProviderProfileResource
    {
        return ProviderProfileResource::make(self::loadDetails($request->user()->providerProfile));
    }

    public function update(UpdateProfileRequest $request): ProviderProfileResource
    {
        $profile = $request->profile();

        DB::transaction(function () use ($request, $profile): void {
            $profile->update($request->safe()->only(['business_name', 'description', 'governorate_id', 'latitude', 'longitude']));
            $profile->services()
                ->unless($request->boolean('apply_governorate_to_services'), fn (Builder $services) => $services->whereNull('governorate_id'))
                ->update(['governorate_id' => $profile->governorate_id]);
            $profile->subCategories()->sync($request->validated('sub_category_ids', []));
            $profile->interests()->sync($request->validated('interest_ids', []));
        });

        return ProviderProfileResource::make(self::loadDetails($profile->fresh()));
    }

    public static function loadDetails(ProviderProfile $profile): ProviderProfile
    {
        return $profile->load([
            'mainCategory',
            'subCategories',
            'interests',
            'contacts',
            'workingHours' => fn ($query) => $query->orderBy('day_of_week')->orderBy('opens_at'),
            'images',
        ]);
    }
}
