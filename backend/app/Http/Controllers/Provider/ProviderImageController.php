<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\ImageOrderRequest;
use App\Http\Requests\Provider\UploadImageRequest;
use App\Http\Resources\ProviderProfileResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ProviderImageController extends Controller
{
    /**
     * Add an image at the end of the gallery.
     */
    public function store(UploadImageRequest $request): ProviderProfileResource
    {
        $profile = $request->user()->providerProfile;

        $profile->images()->create([
            'path' => $request->file('image')->store("providers/{$profile->id}/gallery", 'uploads'),
            'sort_order' => ($profile->images()->max('sort_order') ?? -1) + 1,
        ]);

        return ProviderProfileResource::make(ProfileController::loadDetails($profile));
    }

    /**
     * Remove one of the provider's own gallery images and its file.
     */
    public function destroy(Request $request, int $image): ProviderProfileResource
    {
        $profile = $request->user()->providerProfile;
        Gate::authorize('edit', $profile);

        $providerImage = $profile->images()->findOrFail($image);
        Storage::disk('uploads')->delete($providerImage->path);
        $providerImage->delete();

        return ProviderProfileResource::make(ProfileController::loadDetails($profile));
    }

    public function order(ImageOrderRequest $request): ProviderProfileResource
    {
        $profile = $request->user()->providerProfile;

        DB::transaction(function () use ($request, $profile): void {
            foreach ($request->validated('image_ids') as $position => $imageId) {
                $profile->images()->whereKey($imageId)->update(['sort_order' => $position]);
            }
        });

        return ProviderProfileResource::make(ProfileController::loadDetails($profile));
    }
}
