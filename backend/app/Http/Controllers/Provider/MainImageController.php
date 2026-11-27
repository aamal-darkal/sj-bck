<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\UploadImageRequest;
use App\Http\Resources\ProviderProfileResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class MainImageController extends Controller
{
    /**
     * Upload the main image, replacing (and deleting) the previous one.
     */
    public function store(UploadImageRequest $request): ProviderProfileResource
    {
        $profile = $request->user()->providerProfile;
        $previous = $profile->main_image;

        $profile->update(['main_image' => $request->file('image')->store("providers/{$profile->id}", 'uploads')]);

        if ($previous) {
            Storage::disk('uploads')->delete($previous);
        }

        return ProviderProfileResource::make(ProfileController::loadDetails($profile));
    }

    public function destroy(Request $request): ProviderProfileResource
    {
        $profile = $request->user()->providerProfile;
        Gate::authorize('edit', $profile);

        if ($profile->main_image) {
            Storage::disk('uploads')->delete($profile->main_image);
            $profile->update(['main_image' => null]);
        }

        return ProviderProfileResource::make(ProfileController::loadDetails($profile));
    }
}
